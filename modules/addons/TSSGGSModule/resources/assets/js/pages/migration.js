/**
 * Migration page: the runner of a migration run (template admin/migration/run.tpl, Alpine x-data).
 * While the run is not finished it posts "batch" again and again; each answer brings the progress
 * ({ status, percent, jobs: { done, skipped, failed, pending }, finished, error }). A short pause between the
 * batches keeps the admin session and the server responsive. Leaving the page stops the loop; the run goes on
 * when the page is opened again.
 * The five steps of the run (pause, back up, move, switch and check, old module off) are marked done / current /
 * waiting from the run's status: "preparing" covers the pause and the backups, "running" the services, "switching"
 * the switch, the check and the old module's switch-off.
 */
function moduleMigrationRunner(config) {
    'use strict';

    return {
        id: config.id,
        batchUrl: config.batchUrl,
        states: config.states || {},
        progress: config.progress,
        error: config.progress.error || '',
        running: false,
        // the run ended while this page was open: the page reloads itself to show the result
        justFinished: false,

        // index of the step the run is at; 5 = all done, -1 = stopped (failed or rolled back)
        currentStep: function () {
            var at = { preparing: 1, running: 2, switching: 3, completed: 5 };
            return Object.prototype.hasOwnProperty.call(at, this.progress.status) ? at[this.progress.status] : -1;
        },

        stepState: function (index) {
            var current = this.currentStep();
            if (current < 0) {
                return 'off';
            }
            return index < current ? 'done' : (index === current ? 'current' : 'todo');
        },

        init: function () {
            if (!this.progress.finished) {
                this.running = true;
                this.step();
            }
        },

        step: function () {
            var self = this;
            var form = new FormData();
            var root = document.getElementById('mod-root');
            form.append('id', this.id);
            form.append('token', root ? root.getAttribute('data-token') : '');

            fetch(this.batchUrl, { method: 'POST', body: form, credentials: 'same-origin' })
                .then(function (response) { return response.json(); })
                .then(function (data) {
                    if (!data || data.status !== 'success') {
                        self.error = (data && data.message) || 'Request failed';
                        self.running = false;
                        return;
                    }
                    self.progress = data.progress;
                    self.error = data.progress.error || '';
                    if (data.progress.finished) {
                        self.running = false;
                        self.justFinished = true;
                        // the result (and in the wizard the Continue button) comes with the page: load it by
                        // itself, the "Reload" link stays for a browser that does not
                        setTimeout(function () { window.location.reload(); }, 1500);
                        return;
                    }
                    setTimeout(function () { self.step(); }, 400);
                })
                .catch(function (err) {
                    self.error = (err && err.message) ? err.message : 'Request failed';
                    self.running = false;
                });
        }
    };
}
