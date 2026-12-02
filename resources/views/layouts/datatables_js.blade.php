<!-- DataTables (Bootstrap 4 integration) -->
<script src="https://cdn.datatables.net/1.10.19/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/1.10.19/js/dataTables.bootstrap4.min.js"></script>
<script src="https://cdn.datatables.net/buttons/1.3.1/js/dataTables.buttons.min.js"></script>
<script src="https://cdn.datatables.net/buttons/1.3.1/js/buttons.bootstrap4.min.js"></script>
<script src="https://cdn.datatables.net/buttons/1.3.1/js/buttons.colVis.min.js"></script>
<script src="{{ asset('vendor/datatables/buttons.server-side.js') }}"></script>
<script>
    // SPD PAY defaults; per-table options from the DataTable classes still take precedence.
    var SPD_ENUMS = {
        PENDING: ['Pending', 'gold'], AWAITING: ['Awaiting', 'gold'],
        BANK_DETAILS_ADDED: ['Details added', 'neutral'], READY_FOR_ADVICE: ['Ready for advice', 'neutral'],
        ADVICE_GENERATED: ['Advice generated', 'neutral'], CASHIER_SIGNED: ['Chief Cashier signed', 'neutral'],
        FINANCE_SIGNED: ['Finance signed', 'green'], ADVICE_SENT: ['Advice sent', 'green'],
        SMS_SENT: ['SMS sent', 'green'], COMPLETED: ['Completed', 'green'], CANCELLED: ['Cancelled', 'red'],
        CHEQUE: ['Cheque', 'neutral'], CASH: ['Cash', 'neutral'],
        STAFF: ['Staff', 'neutral'], COMPANY: ['Company', 'neutral'], INDIVIDUAL: ['Individual', 'neutral'], ORGANIZATION: ['Organisation', 'neutral'],
        'INITIAL DEPOSIT': ['Initial deposit', 'green'], INTEREST: ['Interest', 'green'], RECEIPTS: ['Receipts', 'green'],
        TRANSFER_CREDIT: ['Transfer in', 'green'], FUNDS_TRANSFER: ['Funds transfer', 'neutral'],
        CHARGES: ['Charges', 'red'], ADVICE_PAYMENTS: ['Advice payments', 'red'], TRANSFER_DEBIT: ['Transfer out', 'red']
    };

    $.extend(true, $.fn.dataTable.defaults, {
        // Columns size to their content; wide tables scroll inside .spd-table-scroll.
        autoWidth: false,
        // Display-only: exports and printing still use the raw server values.
        createdRow: function (row) {
            $('td.spd-clip', row).each(function () {
                this.title = $.trim($(this).text());
            });
            $('td', row).each(function () {
                var match = SPD_ENUMS[$.trim($(this).text())];
                if (match) {
                    $(this).html('<span class="spd-pill spd-pill--' + match[1] + '">' + match[0] + '</span>');
                }
            });
        },
        language: {
            search: '',
            searchPlaceholder: 'Search…',
            info: 'Showing _START_–_END_ of _TOTAL_',
            infoEmpty: 'No records',
            infoFiltered: '(filtered from _MAX_)',
            emptyTable: 'Nothing here yet',
            zeroRecords: 'No matching records',
            processing: 'Loading…',
            paginate: { previous: '‹', next: '›' }
        }
    });

    // Let wide tables scroll inside their card instead of overflowing the page.
    $(document).on('init.dt', function (e, settings) {
        var table = $(settings.nTable);
        if (!table.parent().hasClass('spd-table-scroll')) {
            table.wrap('<div class="spd-table-scroll"></div>');
        }
    });
</script>
