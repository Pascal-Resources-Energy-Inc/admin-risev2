<style>
  .transaction-entry-modal .modal-dialog{width:calc(100% - 2rem);max-width:760px}
  .transaction-entry-modal .modal-content{overflow:hidden;border:1px solid #dfe8ef;border-radius:18px;box-shadow:0 24px 70px rgba(19,43,66,.24)}
  .transaction-entry-modal .modal-header{align-items:center;gap:13px;padding:19px 23px;border-bottom:1px solid #e6eef4;background:linear-gradient(135deg,#f4fbfe,#e8f7fc)}
  .transaction-entry-modal .transaction-modal-icon{display:grid;width:44px;height:44px;flex:0 0 44px;place-items:center;border-radius:13px;background:#d9f2f9;color:#0789ae;font-size:20px}
  .transaction-entry-modal .transaction-modal-heading{min-width:0;flex:1}
  .transaction-entry-modal .transaction-modal-heading h5{margin:0;color:#18334d;font-size:18px;font-weight:850;letter-spacing:-.02em}
  .transaction-entry-modal .transaction-modal-heading p{margin:3px 0 0;color:#718398;font-size:12px}
  .transaction-entry-modal .modal-body{padding:22px 24px}
  .transaction-entry-modal .transaction-field{position:relative;z-index:1;min-width:0}
  .transaction-entry-modal .transaction-field:has(.ts-wrapper.dropdown-active){z-index:20}
  .transaction-entry-modal .form-label,.transaction-entry-modal .transaction-item-label{display:block;margin:0 0 7px;color:#344b62;font-size:12px;font-weight:800}
  .transaction-entry-modal .required-mark{color:#e35c59}
  .transaction-entry-modal select.transaction-choice{display:block;width:100%;min-height:48px;padding:10px 38px 10px 13px;border:1px solid #d7e2ec;border-radius:11px;background-color:#fff;color:#253d54;font-size:14px}
  .transaction-entry-modal select.transaction-choice:focus{border-color:#2ea7ce;outline:0;box-shadow:0 0 0 3px rgba(23,151,190,.12)}
  .transaction-entry-modal .ts-wrapper{width:100%;font-size:14px}
  .transaction-entry-modal .ts-wrapper .ts-control{min-height:48px;align-items:center;padding:10px 13px;border:1px solid #d7e2ec;border-radius:11px;background:#fff;box-shadow:none;color:#253d54;font-size:14px}
  .transaction-entry-modal .ts-wrapper.focus .ts-control{border-color:#2ea7ce;box-shadow:0 0 0 3px rgba(23,151,190,.12)}
  .transaction-entry-modal .ts-dropdown{z-index:1090;max-height:min(280px,42vh);overflow:hidden;border:1px solid #d7e2ec;border-radius:11px;box-shadow:0 12px 26px rgba(22,44,65,.14)}
  .transaction-entry-modal .ts-dropdown .ts-dropdown-content{max-height:min(278px,40vh);overflow-y:auto;overscroll-behavior:contain}
  .transaction-entry-modal .ts-dropdown .option{padding:10px 13px;font-size:13px}
  .transaction-entry-modal .transaction-item-options{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:10px}
  .transaction-entry-modal .transaction-item-option{position:relative;display:flex;min-height:54px;align-items:center;gap:10px;margin:0;padding:12px 14px;border:1px solid #dce6ee;border-radius:11px;background:#fff;color:#344b62;cursor:pointer;transition:border-color .15s ease,background .15s ease,box-shadow .15s ease}
  .transaction-entry-modal .transaction-item-option:has(input:checked){border-color:#19a0c8;background:#f0fbfe;box-shadow:0 0 0 2px rgba(25,160,200,.08)}
  .transaction-entry-modal .transaction-item-option input{width:17px;height:17px;flex:0 0 17px;margin:0;accent-color:#078eaf}
  .transaction-entry-modal .transaction-item-option span{font-size:13px;font-weight:700;line-height:1.35}
  .transaction-entry-modal .transaction-input{min-height:48px;border:1px solid #d7e2ec;border-radius:11px;color:#253d54;font-size:14px}
  .transaction-entry-modal .transaction-input:focus{border-color:#2ea7ce;box-shadow:0 0 0 3px rgba(23,151,190,.12)}
  .transaction-entry-modal .transaction-quantity .input-group{max-width:210px;overflow:hidden;border:1px solid #d7e2ec;border-radius:11px;background:#f6fafc}
  .transaction-entry-modal .transaction-quantity .btn{width:44px;border:0;background:#eef7fa;color:#167d9c;font-size:18px;font-weight:800}
  .transaction-entry-modal .transaction-quantity .btn:hover{background:#e2f3f8}
  .transaction-entry-modal .transaction-quantity input{min-height:46px;border:0;border-right:1px solid #d7e2ec;border-left:1px solid #d7e2ec;background:#fff;font-size:14px;font-weight:750}
  .transaction-entry-modal .modal-footer{gap:9px;padding:15px 24px;border-top:1px solid #e8eff4;background:#fbfdff}
  .transaction-entry-modal .modal-footer .btn{min-width:112px;min-height:42px;border-radius:10px;font-size:13px;font-weight:800}
  .transaction-entry-modal .transaction-save-button{border:0;background:#0b91b4;color:#fff}
  .transaction-entry-modal .transaction-save-button:hover{background:#087b9b;color:#fff}
  .transaction-entry-modal .transaction-error-list{margin:0 0 16px;padding:12px 15px;border:1px solid #f1c7c4;border-radius:10px;background:#fff5f4;color:#a33b34;font-size:12px}
  @media(max-width:575.98px){
    .transaction-entry-modal .modal-dialog{width:100%;max-width:none;height:100%;margin:0}
    .transaction-entry-modal .modal-content{height:100dvh;border:0;border-radius:0}
    .transaction-entry-modal .modal-header{padding:15px 16px}
    .transaction-entry-modal .modal-body{overflow-y:auto;padding:17px 16px}
    .transaction-entry-modal .transaction-item-options{grid-template-columns:1fr}
    .transaction-entry-modal .transaction-quantity .input-group{max-width:none}
    .transaction-entry-modal .modal-footer{padding:12px 16px max(12px,env(safe-area-inset-bottom))}
    .transaction-entry-modal .modal-footer .btn{flex:1}
  }
</style>

<div class="modal fade transaction-entry-modal" id="addTransactionModalAdmin" tabindex="-1" aria-labelledby="addTransactionModalAdminLabel" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
    <form id="addTransactionForm" method="POST" action="{{ url('store-transaction-admin') }}" class="w-100">
      @csrf
      <div class="modal-content">
        <div class="modal-header">
          <span class="transaction-modal-icon" aria-hidden="true"><i class="bi bi-receipt"></i></span>
          <div class="transaction-modal-heading">
            <h5 id="addTransactionModalAdminLabel">Add Transaction</h5>
            <p>Select the dealer, customer, product, and transaction date.</p>
          </div>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>

        <div class="modal-body">
          @if ($errors->any())
            <div class="transaction-error-list" role="alert">
              <strong>Transaction could not be saved.</strong>
              <ul class="mb-0 mt-1">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
            </div>
          @endif

          <div class="row g-3">
            <div class="col-12 col-md-6 transaction-field">
              <label for="dealer" class="form-label">Select Dealer <span class="required-mark">*</span></label>
              <select id="dealer" name="dealer" class="transaction-choice" placeholder="Search or choose a dealer" required>
                <option value="" disabled selected hidden></option>
                @foreach($dealers as $dealer)
                  <option value="{{ $dealer->user_id }}" {{ (string) old('dealer') === (string) $dealer->user_id ? 'selected' : '' }}>{{ $dealer->name }}</option>
                @endforeach
              </select>
            </div>

            <div class="col-12 col-md-6 transaction-field">
              <label for="customerSelect" class="form-label">Select Customer <span class="required-mark">*</span></label>
              <select id="customerSelect" name="customer_id" class="transaction-choice" placeholder="Search or choose a customer" required>
                <option value="" disabled selected hidden></option>
                @foreach($customers as $customer)
                  @php
                    $fullName = $customer->name;
                    $parts = explode(' ', $fullName);
                    $lastName = array_pop($parts);
                    $masked = str_repeat('*', strlen(implode(' ', $parts))) . ' ' . $lastName;
                    $serial = $customer->serial->serial_number ?? '';
                    $maskedSerial = str_repeat('*', max(0, strlen($serial) - 5)) . substr($serial, -5);
                    $center = (string) ($customer->center ?? '');
                    $maskedCenter = str_repeat('*', max(0, strlen($center) - 5)) . substr($center, -5);
                  @endphp
                  <option value="{{ $customer->id }}" {{ (string) old('customer_id') === (string) $customer->id ? 'selected' : '' }}>{{ trim($masked) }} - {{ $maskedSerial }} - {{ $maskedCenter }}</option>
                @endforeach
              </select>
            </div>

            <div class="col-12 transaction-field">
              <fieldset class="border-0 p-0 m-0">
                <legend class="transaction-item-label">Select Item <span class="required-mark">*</span></legend>
                <div class="transaction-item-options">
                  @foreach($items as $key => $item)
                    <label class="transaction-item-option" for="transactionItem{{ $item->id }}">
                      <input type="radio" id="transactionItem{{ $item->id }}" name="item_id" @if((string) old('item_id', $key === 0 ? $item->id : '') === (string) $item->id) checked @endif value="{{ $item->id }}" required>
                      <span>{{ $item->item }}</span>
                    </label>
                  @endforeach
                </div>
              </fieldset>
            </div>

            <div class="col-12 col-md-5 transaction-field transaction-quantity">
              <label for="qtyInput" class="form-label">Quantity <span class="required-mark">*</span></label>
              <div class="input-group">
                <button type="button" class="btn" id="qtyMinus" aria-label="Decrease quantity">−</button>
                <input type="number" name="qty" id="qtyInput" class="form-control text-center" value="{{ old('qty', 1) }}" min="1" required>
                <button type="button" class="btn" id="qtyPlus" aria-label="Increase quantity">+</button>
              </div>
            </div>

            <div class="col-12 col-md-7 transaction-field">
              <label for="transactionDate" class="form-label">Date <span class="required-mark">*</span></label>
              <input id="transactionDate" type="date" value="{{ old('date', date('Y-m-d')) }}" max="{{ date('Y-m-d') }}" name="date" class="form-control transaction-input" required>
            </div>
          </div>
        </div>

        <div class="modal-footer">
          <button type="button" class="btn btn-light border" data-bs-dismiss="modal">Close</button>
          <button type="submit" class="btn transaction-save-button"><i class="bi bi-floppy me-1"></i> Save transaction</button>
        </div>
      </div>
    </form>
  </div>
</div>

<script>
(function () {
  var initialized = false;

  function initializeTransactionChoices() {
    if (initialized) return;
    var modal = document.getElementById('addTransactionModalAdmin');
    var dealerElement = document.getElementById('dealer');
    var customerElement = document.getElementById('customerSelect');
    if (!modal || !dealerElement || !customerElement || !window.TomSelect) return false;

    var settings = {
      create: false,
      allowEmptyOption: false,
      maxOptions: 500,
      openOnFocus: true,
      closeAfterSelect: true,
      placeholder: 'Search or choose an option',
      selectOnTab: true,
      render: {
        no_results: function (data, escape) {
          return '<div class="no-results">No matching options found for &ldquo;' + escape(data.input) + '&rdquo;</div>';
        }
      }
    };

    [dealerElement, customerElement].forEach(function (element) {
      if (element.tomselect) return;
      new TomSelect(element, Object.assign({}, settings, {
        // Keep each popup anchored to its own field instead of sharing one modal-level layer.
        dropdownParent: element.closest('.transaction-field'),
        placeholder: element.getAttribute('placeholder') || settings.placeholder
      }));
    });

    initialized = !!(dealerElement.tomselect && customerElement.tomselect);

    // Reposition and refresh after Bootstrap finishes its modal transition.
    modal.addEventListener('shown.bs.modal', function () {
      [dealerElement, customerElement].forEach(function (element) {
        if (element.tomselect) {
          element.tomselect.positionDropdown();
          element.tomselect.refreshOptions(false);
        }
      });
    });

    return initialized;
  }

  function waitForTomSelect(attempt) {
    if (initializeTransactionChoices() || attempt >= 30) return;
    window.setTimeout(function () { waitForTomSelect(attempt + 1); }, 100);
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', function () { waitForTomSelect(0); }, { once: true });
  } else {
    waitForTomSelect(0);
  }

  var quantityInput = document.getElementById('qtyInput');
  var minusButton = document.getElementById('qtyMinus');
  var plusButton = document.getElementById('qtyPlus');
  if (quantityInput && minusButton && plusButton) {
    minusButton.addEventListener('click', function () {
      quantityInput.value = Math.max(1, (parseInt(quantityInput.value, 10) || 1) - 1);
      quantityInput.dispatchEvent(new Event('change', { bubbles: true }));
    });
    plusButton.addEventListener('click', function () {
      quantityInput.value = (parseInt(quantityInput.value, 10) || 0) + 1;
      quantityInput.dispatchEvent(new Event('change', { bubbles: true }));
    });
  }

  @if ($errors->any())
  document.addEventListener('DOMContentLoaded', function () {
    var modalElement = document.getElementById('addTransactionModalAdmin');
    if (modalElement && window.bootstrap) window.bootstrap.Modal.getOrCreateInstance(modalElement).show();
  });
  @endif
})();
</script>
