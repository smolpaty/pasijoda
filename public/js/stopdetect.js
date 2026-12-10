/*
 * Automatic stop detection for the driver phone (also used by the calibration page).
 * Input: GPS fixes about once per second. Output: stop start and stop end events.
 * A stop is declared when, over the last `stopWindow` seconds, the jeepney moved less than
 * `stopMove` metres and was slower than `slowSpeed`. It is reported once it has lasted `minStop`
 * seconds, but its start time is back-dated to when the stillness began. It ends when the
 * jeepney is more than `resume` metres from the stop position; the end time is the last moment
 * it was still near it. Fixes with poor accuracy are ignored.
 * All values are initial values (settings) and need calibration with a pilot drive.
 */
(function (root, factory) {
    if (typeof module === 'object' && module.exports) { module.exports = factory(); }
    else { root.StopDetect = factory(); }
}(typeof self !== 'undefined' ? self : this, function () {
    'use strict';

    var DEFAULTS = { slowSpeed: 3, stopMove: 6, stopWindow: 5, minStop: 5, resume: 12, maxAcc: 40, maxGap: 15 };

    function dist(a, b) {                       // haversine, metres
        var R = 6371000, rad = Math.PI / 180;
        var dLat = (b.lat - a.lat) * rad, dLng = (b.lng - a.lng) * rad;
        var x = Math.sin(dLat / 2) * Math.sin(dLat / 2) +
            Math.cos(a.lat * rad) * Math.cos(b.lat * rad) * Math.sin(dLng / 2) * Math.sin(dLng / 2);
        return 2 * R * Math.asin(Math.min(1, Math.sqrt(x)));
    }

    function Detector(params, handlers) {
        this.p = {};
        for (var k in DEFAULTS) { this.p[k] = (params && params[k] != null) ? Number(params[k]) : DEFAULTS[k]; }
        this.on = handlers || {};
        this.buf = [];          // recent good fixes
        this.stop = null;       // { anchor, t0, lastStill, reported }
    }

    Detector.prototype.push = function (f) {
        var p = this.p;
        if (f.acc != null && f.acc > p.maxAcc) { return; }
        var last = this.buf.length ? this.buf[this.buf.length - 1] : null;
        if (last && f.t - last.t > p.maxGap) { this._gap(); }
        if (last && f.t <= last.t) { return; }   // out of order or duplicate
        this.buf.push(f);
        while (this.buf.length > 1 && f.t - this.buf[0].t > p.stopWindow + 1) { this.buf.shift(); }

        if (this.stop) { this._inStop(f); return; }
        if (this._still()) {
            var first = this.buf[0];
            this.stop = { anchor: { lat: first.lat, lng: first.lng, acc: first.acc }, t0: first.t, lastStill: f.t, reported: false };
            this._inStop(f);
        }
    };

    // Stillness check over the window.
    Detector.prototype._still = function () {
        var p = this.p, b = this.buf;
        if (b.length < 2 || b[b.length - 1].t - b[0].t < p.stopWindow * 0.8) { return false; }
        var first = b[0], maxD = 0, sp = 0, n = 0;
        for (var i = 1; i < b.length; i++) {
            maxD = Math.max(maxD, dist(first, b[i]));
            var s = b[i].speed != null ? b[i].speed : dist(b[i - 1], b[i]) / Math.max(0.1, b[i].t - b[i - 1].t);
            sp += s; n++;
        }
        return maxD < p.stopMove && (sp / n) < p.slowSpeed;
    };

    Detector.prototype._inStop = function (f) {
        var p = this.p, s = this.stop, d = dist(s.anchor, f);
        if (d > p.resume) { this._finish(); return; }
        if (d <= p.stopMove) { s.lastStill = f.t; }
        if (!s.reported && f.t - s.t0 >= p.minStop) {
            s.reported = true;
            if (this.on.start) { this.on.start({ t: s.t0, lat: s.anchor.lat, lng: s.anchor.lng, acc: s.anchor.acc }); }
        }
    };

    Detector.prototype._finish = function () {
        var s = this.stop;
        this.stop = null;
        this.buf = this.buf.slice(-1);          // start fresh from the newest fix
        if (s && s.reported && this.on.end) {
            this.on.end({ t: s.t0, tEnd: s.lastStill, durationS: Math.max(0, Math.round(s.lastStill - s.t0)), lat: s.anchor.lat, lng: s.anchor.lng });
        }
    };

    Detector.prototype._gap = function () {     // GPS lost: do not claim a stop across a gap
        if (this.stop) { this._finish(); }
        this.buf = [];
    };

    /** Is a stop in progress and already reported? */
    Detector.prototype.active = function () { return !!(this.stop && this.stop.reported); };

    /** Close any open stop (e.g. when the driver page closes). */
    Detector.prototype.flush = function () { if (this.stop) { this._finish(); } };

    /** Offline use: run the detector over a list of fixes, return the stops. */
    function run(fixes, params) {
        var out = [], open = null;
        var d = new Detector(params, {
            start: function (e) { open = { t: e.t, lat: e.lat, lng: e.lng }; },
            end: function (e) { out.push(e); open = null; }
        });
        fixes.forEach(function (f) { d.push(f); });
        d.flush();
        return out;
    }

    return { Detector: Detector, run: run, dist: dist, DEFAULTS: DEFAULTS };
}));
