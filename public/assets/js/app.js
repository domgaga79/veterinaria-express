(function(){
  document.querySelectorAll('[data-confirm]').forEach(function(el){
    el.addEventListener('click', function(e){
      if(!confirm(el.getAttribute('data-confirm') || 'Confirma esta ação?')) e.preventDefault();
    });
  });

  function updatePetOptions(){
    var tutorSelect = document.querySelector('[data-filter-pets]');
    var petSelect = document.querySelector('[data-pet-select]');
    if(!tutorSelect || !petSelect) return;
    var tutorId = tutorSelect.value;
    Array.from(petSelect.options).forEach(function(opt){
      if(!opt.value) { opt.hidden = false; return; }
      opt.hidden = tutorId && opt.getAttribute('data-tutor-id') !== tutorId;
    });
    if(petSelect.selectedOptions[0] && petSelect.selectedOptions[0].hidden) petSelect.value = '';
  }
  document.addEventListener('change', function(e){ if(e.target.matches('[data-filter-pets]')) updatePetOptions(); });
  updatePetOptions();

  var itemData = window.VET_ITEMS || {produtos:{}, servicos:{}};
  var saleLines = document.getElementById('sale-lines');
  function money(v){ return (Number(v)||0).toLocaleString('pt-BR',{minimumFractionDigits:2,maximumFractionDigits:2}); }
  function lineTotal(row){
    var qtd = Number(row.querySelector('[name="quantidade[]"]').value || 0);
    var val = Number(String(row.querySelector('[name="valor_unitario[]"]').value || '0').replace(',','.'));
    row.querySelector('.line-total').textContent = 'R$ ' + money(qtd * val);
    calcSaleTotal();
  }
  function calcSaleTotal(){
    if(!saleLines) return;
    var total = 0;
    saleLines.querySelectorAll('.sale-row').forEach(function(row){
      var qtd = Number(row.querySelector('[name="quantidade[]"]').value || 0);
      var val = Number(String(row.querySelector('[name="valor_unitario[]"]').value || '0').replace(',','.'));
      total += qtd * val;
    });
    var desc = Number(String((document.querySelector('[name="desconto"]')||{}).value || '0').replace(',','.'));
    var subtotalEl = document.getElementById('subtotal-venda');
    var totalEl = document.getElementById('total-venda');
    if(subtotalEl) subtotalEl.textContent = 'R$ ' + money(total);
    if(totalEl) totalEl.textContent = 'R$ ' + money(Math.max(0, total - desc));
  }
  function hydrateRow(row){
    var tipo = row.querySelector('[name="tipo_item[]"]');
    var item = row.querySelector('[name="item_id[]"]');
    var desc = row.querySelector('[name="descricao[]"]');
    var val = row.querySelector('[name="valor_unitario[]"]');
    function fillOptions(){
      var current = item.value;
      item.innerHTML = '<option value="">Selecione</option>';
      var group = tipo.value === 'servico' ? itemData.servicos : itemData.produtos;
      Object.keys(group || {}).forEach(function(id){
        var o = document.createElement('option');
        o.value = id; o.textContent = group[id].nome + ' - R$ ' + money(group[id].preco);
        item.appendChild(o);
      });
      item.value = current;
    }
    function fillItem(){
      var group = tipo.value === 'servico' ? itemData.servicos : itemData.produtos;
      var data = group[item.value];
      if(data){ desc.value = data.nome; val.value = Number(data.preco).toFixed(2); }
      lineTotal(row);
    }
    tipo.addEventListener('change', function(){ fillOptions(); fillItem(); });
    item.addEventListener('change', fillItem);
    row.querySelectorAll('input,select').forEach(function(input){ input.addEventListener('input', function(){ lineTotal(row); }); });
    var rm = row.querySelector('.remove-line');
    if(rm) rm.addEventListener('click', function(){ if(saleLines.querySelectorAll('.sale-row').length > 1){ row.remove(); calcSaleTotal(); } });
    fillOptions(); lineTotal(row);
  }
  if(saleLines){
    saleLines.querySelectorAll('.sale-row').forEach(hydrateRow);
    var addBtn = document.getElementById('add-sale-line');
    if(addBtn){
      addBtn.addEventListener('click', function(){
        var first = saleLines.querySelector('.sale-row');
        var clone = first.cloneNode(true);
        clone.querySelectorAll('input').forEach(function(i){ if(i.name === 'quantidade[]') i.value = '1'; else i.value = ''; });
        clone.querySelectorAll('select').forEach(function(s){ s.value = s.name === 'tipo_item[]' ? 'produto' : ''; });
        clone.querySelector('.line-total').textContent = 'R$ 0,00';
        saleLines.appendChild(clone); hydrateRow(clone); calcSaleTotal();
      });
    }
    document.addEventListener('input', function(e){ if(e.target.name === 'desconto') calcSaleTotal(); });
  }
})();
