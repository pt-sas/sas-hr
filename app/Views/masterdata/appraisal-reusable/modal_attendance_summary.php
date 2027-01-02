<!-- =================================================================== -->
<!-- REUSABLE ATTENDANCE SUMMARY (REKAP KEHADIRAN) MODAL COMPONENT       -->
<!-- =================================================================== -->
<style>
    #modal_attendance_summary .ap-att-meta-bar {
        display: flex;
        flex-wrap: wrap;
        justify-content: space-between;
        align-items: center;
        gap: 12px 16px;
        padding: 14px 16px;
        background: var(--ap-surface-2, #f8fafc);
        border: 1.5px solid var(--ap-line-soft, #cbd5e1);
        border-radius: var(--ap-radius, 4px);
        margin-bottom: 14px;
    }
    #modal_attendance_summary .ap-att-emp-name {
        font-size: 15px;
        font-weight: 800;
        color: var(--ap-ink, #0f172a);
        line-height: 1.3;
    }
    #modal_attendance_summary .ap-att-emp-nik {
        font-family: var(--ap-mono, monospace);
        font-size: 13px;
        font-weight: 600;
        color: var(--ap-muted, #475569);
        margin-left: 4px;
    }
    #modal_attendance_summary .ap-att-emp-sub {
        font-size: 12.5px;
        color: var(--ap-muted, #475569);
        margin-top: 2px;
    }
    #modal_attendance_summary .ap-att-meta-right {
        display: flex;
        flex-direction: column;
        align-items: flex-end;
        gap: 6px;
    }
    #modal_attendance_summary .ap-att-period-badge {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 3px 10px;
        border-radius: 3px;
        font-size: 12px;
        font-weight: 700;
        background: #f1f5f9;
        color: #334155;
        border: 1.5px solid #64748b;
    }
    #modal_attendance_summary .ap-att-table-wrap {
        overflow-x: auto;
        -webkit-overflow-scrolling: touch;
    }
    #modal_attendance_summary .ap-att-table {
        width: 100%;
        border-collapse: collapse;
        margin: 0;
        font-size: 13px;
        color: var(--ap-ink-2, #111827);
    }
    #modal_attendance_summary .ap-att-table thead th {
        background: var(--ap-surface-2, #f8fafc);
        color: var(--ap-ink, #0f172a);
        font-size: 11.5px;
        font-weight: 800;
        text-transform: uppercase;
        letter-spacing: 0.04em;
        padding: 10px 12px;
        border-bottom: 2px solid var(--ap-line-soft, #cbd5e1);
        border-right: 1px solid #e2e8f0;
        white-space: nowrap;
    }
    #modal_attendance_summary .ap-att-table thead th:last-child {
        border-right: none;
    }
    #modal_attendance_summary .ap-att-table thead th.col-num,
    #modal_attendance_summary .ap-att-table tbody td.col-num {
        text-align: center;
        font-family: var(--ap-mono, monospace);
        font-variant-numeric: tabular-nums;
        width: 78px;
        min-width: 72px;
    }
    #modal_attendance_summary .ap-att-table thead th.col-total,
    #modal_attendance_summary .ap-att-table tbody td.col-total {
        text-align: center;
        font-family: var(--ap-mono, monospace);
        font-variant-numeric: tabular-nums;
        font-weight: 800;
        width: 84px;
        min-width: 78px;
        background: #f8fafc;
        border-left: 1.5px solid var(--ap-line-soft, #cbd5e1);
    }
    #modal_attendance_summary .ap-att-table tbody tr.att-group-row td {
        background: #f1f5f9;
        color: #334155;
        font-size: 11px;
        font-weight: 800;
        letter-spacing: 0.05em;
        text-transform: uppercase;
        padding: 7px 12px;
        border-top: 1px solid var(--ap-line-soft, #cbd5e1);
        border-bottom: 1px solid var(--ap-line-soft, #cbd5e1);
    }
    #modal_attendance_summary .ap-att-table tbody tr.att-item-row td {
        padding: 8px 12px;
        border-bottom: 1px solid #e2e8f0;
        border-right: 1px solid #e2e8f0;
        vertical-align: middle;
    }
    #modal_attendance_summary .ap-att-table tbody tr.att-item-row td:last-child {
        border-right: none;
    }
    #modal_attendance_summary .ap-att-table tbody tr.att-item-row:hover td {
        background: #f8fafc;
    }
    #modal_attendance_summary .ap-att-table tbody tr.att-item-row td.col-cat {
        padding-left: 26px;
        font-weight: 500;
        color: var(--ap-ink-2, #111827);
    }
    #modal_attendance_summary .att-val-zero {
        color: #94a3b8;
        font-weight: 400;
    }
    #modal_attendance_summary .att-val-nonzero {
        color: var(--ap-ink, #0f172a);
        font-weight: 700;
    }
    #modal_attendance_summary .att-total-pill {
        color: var(--ap-ink, #0f172a);
        font-weight: 700;
    }
    @media (max-width: 576px) {
        #modal_attendance_summary .ap-att-meta-right {
            align-items: flex-start;
        }
    }
</style>

<div class="modal fade" id="modal_attendance_summary" modal-type="not-main" tabindex="-1" role="dialog" aria-labelledby="modal_attendance_summary_title" aria-hidden="true">
    <div class="modal-dialog modal-xl ap-modal-uniform-dialog" role="document">
        <div class="modal-content shadow-lg position-relative ap-modal-uniform-content">
            <div class="ap-wrap" style="max-width: 100%;">
                <!-- MODAL HEADER -->
                <div class="modal-header ap-modal-header d-flex justify-content-between align-items-center">
                    <h5 class="modal-title ap-modal-title font-weight-bold d-flex align-items-center mb-0" id="modal_attendance_summary_title">
                        <i class="fas fa-calendar-check text-primary mr-2" aria-hidden="true"></i>Rekap Kehadiran
                    </h5>
                    <button type="button" class="btn btn-sm btn-close-preview" data-dismiss="modal" aria-label="Tutup">
                        <i class="fas fa-times mr-1" aria-hidden="true"></i> Tutup
                    </button>
                </div>

                <!-- MODAL BODY -->
                <div class="modal-body p-3 p-md-4 ap-modal-uniform-body">
                    <!-- Employee & Period Meta Strip -->
                    <div class="ap-att-meta-bar" id="att_summary_meta" style="display: none;">
                        <div>
                            <div class="ap-att-emp-name">
                                <span id="att_emp_fullname">-</span>
                                <span class="ap-att-emp-nik" id="att_emp_nik"></span>
                            </div>
                            <div class="ap-att-emp-sub" id="att_emp_position">-</div>
                        </div>
                        <div class="ap-att-meta-right">
                            <span class="ap-att-period-badge">
                                <i class="far fa-calendar-alt" aria-hidden="true"></i>
                                <span id="att_period_label">Periode: -</span>
                            </span>
                            <a href="#" target="_blank" class="btn btn-xs btn-outline-success font-weight-bold" id="att_btn_export_excel" style="display: none;">
                                <i class="fas fa-file-excel mr-1" aria-hidden="true"></i> Export Excel
                            </a>
                        </div>
                    </div>

                    <!-- Table Card -->
                    <div class="ap-card mb-0">
                        <div class="ap-card-body p-0" id="att_summary_container">
                            <!-- Dynamically populated via AJAX -->
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
(function() {
    /**
     * Expected JSON response from GET /sas/penilaian/attendanceSummary/{appraisalId}:
     * {
     *   "success": true,
     *   "employee": {
     *     "fullname": "Josuansef Pardede",
     *     "nik": "231103",
     *     "position": "Staff IT",
     *     "division": "Operasional"
     *   },
     *   "period_label": "Sep - Nov 2026",
     *   "export_url": null, // optional URL for [Export Excel] button
     *   "months": [
     *     { "key": "09-2026", "label": "Sep 26" },
     *     { "key": "10-2026", "label": "Okt 26" },
     *     { "key": "11-2026", "label": "Nov 26" }
     *   ],
     *   "rows": [
     *     {
     *       "group": "KETIDAKHADIRAN",
     *       "key": "sakit",
     *       "label": "Sakit",
     *       "values": { "09-2026": 0, "10-2026": 1, "11-2026": 0 },
     *       "total": 1
     *     }
     *   ]
     * }
     */
    var lastAttendancePayload = null;

    function escAtt(str) {
        return $('<div>').text(str == null ? '' : String(str)).html();
    }

    function renderAttendanceTable() {
        var $container = $('#att_summary_container');
        if (!lastAttendancePayload) return;

        var months = lastAttendancePayload.months || [];
        var rows   = lastAttendancePayload.rows || [];

        if (!months.length) {
            $container.html(
                '<div class="text-center py-5 text-muted px-3">' +
                    '<i class="far fa-calendar-times fa-2x mb-2 d-block" aria-hidden="true"></i>' +
                    '<p class="mb-0 small font-weight-bold">Periode rekap absen belum diatur pada siklus penilaian ini.</p>' +
                '</div>'
            );
            return;
        }

        // Group rows while preserving backend order
        var groupOrder = [];
        var grouped    = {};
        $.each(rows, function(_, r) {
            var g = r.group || 'LAINNYA';
            if (!grouped[g]) {
                grouped[g] = [];
                groupOrder.push(g);
            }
            grouped[g].push(r);
        });

        var colSpan = months.length + 2;
        var theadHtml = '<thead><tr><th>Kategori</th>';
        $.each(months, function(_, m) {
            theadHtml += '<th class="col-num">' + escAtt(m.label || m.key) + '</th>';
        });
        theadHtml += '<th class="col-total">TOTAL</th></tr></thead>';

        var tbodyHtml = '<tbody>';
        var visibleRowCount = 0;

        $.each(groupOrder, function(_, groupName) {
            var items = grouped[groupName] || [];
            if (!items.length) return;

            tbodyHtml += '<tr class="att-group-row"><td colspan="' + colSpan + '">' + escAtt(groupName) + '</td></tr>';

            $.each(items, function(_, item) {
                visibleRowCount++;
                var vals  = item.values || {};
                var total = Number(item.total || 0);

                tbodyHtml += '<tr class="att-item-row">';
                tbodyHtml += '<td class="col-cat">' + escAtt(item.label || item.key) + '</td>';

                $.each(months, function(_, m) {
                    var v = Number(vals[m.key] || 0);
                    tbodyHtml += '<td class="col-num">' +
                        (v > 0
                            ? '<span class="att-val-nonzero">' + escAtt(v) + '</span>'
                            : '<span class="att-val-zero">-</span>') +
                        '</td>';
                });

                tbodyHtml += '<td class="col-total">' +
                    (total > 0
                        ? '<span class="att-total-pill">' + escAtt(total) + '</span>'
                        : '<span class="att-val-zero">-</span>') +
                    '</td>';
                tbodyHtml += '</tr>';
            });
        });

        if (visibleRowCount === 0) {
            tbodyHtml += '<tr><td colspan="' + colSpan + '" class="text-center py-4 text-muted">' +
                '<i class="fas fa-check-circle text-success mr-1" aria-hidden="true"></i>' +
                '<span class="small font-weight-bold">Tidak ada catatan ketidakhadiran atau pelanggaran kedisiplinan pada periode ini.</span>' +
                '</td></tr>';
        }

        tbodyHtml += '</tbody>';

        $container.html(
            '<div class="ap-att-table-wrap">' +
                '<table class="ap-att-table">' + theadHtml + tbodyHtml + '</table>' +
            '</div>'
        );
    }

    // Universal Global Function (matches showActivityFeedModal / showScoreComparisonModal)
    window.showAttendanceSummaryModal = function(appraisalId) {
        if (!appraisalId) return;

        var $modal     = $('#modal_attendance_summary');
        var $meta      = $('#att_summary_meta');
        var $container = $('#att_summary_container');
        var $exportBtn = $('#att_btn_export_excel');

        lastAttendancePayload = null;
        $meta.hide();
        $exportBtn.hide().attr('href', '#');
        $modal.modal('show');

        $container.html(
            '<div class="text-center py-5 text-muted">' +
                '<i class="fas fa-spinner fa-spin fa-2x text-primary" aria-hidden="true"></i>' +
                '<p class="mt-2 mb-0 small font-weight-bold">Memuat rekap kehadiran...</p>' +
            '</div>'
        );

        var endpointUrl = (typeof BASE_URL !== 'undefined' ? BASE_URL : '<?= base_url() ?>').replace(/\/+$/, '')
            + '/sas/penilaian/attendanceSummary/' + appraisalId;

        $.ajax({
            url: endpointUrl,
            type: 'GET',
            dataType: 'JSON',
            success: function(res) {
                if (!res || res.success === false) {
                    var errMsg = (res && res.message) ? res.message : 'Gagal memuat rekap kehadiran.';
                    $container.html(
                        '<div class="text-center py-5 text-danger px-3">' +
                            '<i class="fas fa-exclamation-triangle fa-2x mb-2 d-block" aria-hidden="true"></i>' +
                            '<p class="mb-0 font-weight-bold">' + escAtt(errMsg) + '</p>' +
                        '</div>'
                    );
                    return;
                }

                lastAttendancePayload = res;

                var emp = res.employee || {};
                $('#att_emp_fullname').text(emp.fullname || '-');
                $('#att_emp_nik').text(emp.nik ? '(' + emp.nik + ')' : '');

                var subParts = [];
                if (emp.position) subParts.push(emp.position);
                if (emp.division) subParts.push(emp.division);
                $('#att_emp_position').text(subParts.length ? subParts.join(' - ') : '-');

                $('#att_period_label').text('Periode: ' + (res.period_label || '-'));

                if (res.export_url) {
                    $exportBtn.attr('href', res.export_url).show();
                }

                $meta.show();
                renderAttendanceTable();
            },
            error: function(xhr, status, err) {
                $container.html(
                    '<div class="text-center py-5 text-danger px-3">' +
                        '<i class="fas fa-exclamation-triangle fa-2x mb-2 d-block" aria-hidden="true"></i>' +
                        '<p class="mb-0 font-weight-bold">Gagal memuat data rekap kehadiran.</p>' +
                        '<small class="text-muted">ID Penilaian: #' + escAtt(appraisalId) + ' (' + escAtt(err || status) + ')</small>' +
                    '</div>'
                );
            }
        });
    };

    // Bind jQuery listeners after DOMContentLoaded (jQuery loads at the bottom of overview.php)
    document.addEventListener('DOMContentLoaded', function() {
        if (typeof window.jQuery === 'undefined') return;
        var $ = window.jQuery;

        $(document).off('click', '.btn_attendance_summary').on('click', '.btn_attendance_summary', function(e) {
            e.preventDefault();
            var id = $(this).data('id') || $(this).attr('data-id');
            if (id) {
                window.showAttendanceSummaryModal(id);
            }
        });
    });
})();
</script>
