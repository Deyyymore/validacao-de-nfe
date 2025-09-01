  const API = '../api';
const $ = (sel) => document.querySelector(sel);
const $$ = (sel) => [...document.querySelectorAll(sel)];

// Tabs
$$('.tab').forEach(b=>{
  b.addEventListener('click', ()=>{
    $$('.tab').forEach(t=>t.classList.remove('is-active'));
    b.classList.add('is-active');
    const tab = b.dataset.tab;
    $$('.panel').forEach(p=>p.classList.remove('is-active'));
    $('#panel-'+tab).classList.add('is-active');
  });
});

// Toast helper
function toast(msg){
  const el = $('#toast');
  el.textContent = msg;
  el.classList.add('show');
  setTimeout(()=>el.classList.remove('show'), 2200);
}

// Upload
$('#btnUpload').addEventListener('click', upload);

async function upload(){
  const files = $('#xml_files').files;
  if(!files || !files.length){ toast('Selecione um ou mais arquivos .xml'); return; }

  const fd = new FormData();
  // use o campo xml_files[] para múltiplos (mantém compatível com o backend novo)
  [...files].forEach(f => fd.append('xml_files[]', f));

  const res = await fetch(`${API}/upload.php`, { method:'POST', body: fd });
  const json = await res.json().catch(() => ({}));

  if(!json.success){
    $('#out').textContent = JSON.stringify(json, null, 2);
    toast('Falha no envio');
    return;
  }

  // Exibe um relatório por arquivo
  const linhas = json.data.results.map(r => {
    if(r.ok){
      return `✔ ${r.name} → chave ${r.chave} (${r.status})`;
    } else {
      return `✖ ${r.name} → erro: ${r.error}`;
    }
  }).join('\n');

  $('#out').textContent =
`Arquivos processados: ${json.data.processed}/${json.data.total}
Autorizadas: ${json.data.autorizadas} | Rejeitadas: ${json.data.rejeitadas} | Pendentes: ${json.data.pendentes}
---
${linhas}`;

  toast('Lote enviado!');
  list(); logs();
}


// Consulta por chave
$('#btnChave')?.addEventListener('click', consultarChave);
async function consultarChave(){
  const chave = $('#chave_input').value.trim();
  if(chave.length !== 44){ toast('A chave precisa ter 44 dígitos'); return; }
  const r = await fetch(`${API}/nfe.php?chave=`+encodeURIComponent(chave));
  const data = await r.json();
  $('#consulta').textContent = JSON.stringify(data, null, 2);
  toast(data.success ? 'Consulta concluída' : 'NFe não encontrada');
}

// Lista NF-es
let state = { page:1, pages:1 };
$('#btnList').addEventListener('click', ()=>list(1));
$('#prev').addEventListener('click', ()=>{ if(state.page>1) list(state.page-1); });
$('#next').addEventListener('click', ()=>{ if(state.page<state.pages) list(state.page+1); });

async function list(page=1){
  const status = $('#status').value;
  const per = $('#per').value || 10;
  const params = new URLSearchParams({ per_page:per, page });
  if(status) params.set('status', status);

  const r = await fetch(`${API}/nfes.php?`+params.toString());
  const data = await r.json();

  const tbody = $('#tbody-list'); tbody.innerHTML = '';
  if(!data.success){ tbody.innerHTML = `<tr><td colspan="5"><pre>${escapeHTML(JSON.stringify(data,null,2))}</pre></td></tr>`; return; }

  const items = data.data.items || [];
  items.forEach(n=>{
    const tr = document.createElement('tr');

    const badge = (st) => {
      if(st==='autorizada') return `<span class="badge green">autorizada</span>`;
      if(st==='rejeitada')  return `<span class="badge red">rejeitada</span>`;
      return `<span class="badge gray">pendente</span>`;
    };

    tr.innerHTML = `
      <td><code>${n.chave}</code></td>
      <td>R$ ${Number(n.valor_total).toFixed(2)}</td>
      <td>${n.data_emissao || '-'}</td>
      <td>${badge(n.status)}</td>
      <td><button class="btn" data-chave="${n.chave}">Validar agora</button></td>
    `;
    tbody.appendChild(tr);
  });

  // ações
  $$('#tbody-list .btn').forEach(b=>{
    b.addEventListener('click', async ()=>{
      const chave = b.dataset.chave;
      const r = await fetch(`${API}/validate.php?chave=`+encodeURIComponent(chave), { method:'POST' });
      const out = await r.json();
      toast(out.success ? `Status: ${out.data.status}` : 'Falha na validação');
      list(page); logs();
    });
  });

  // paginação
  state.page = page;
  state.pages = Math.max(1, data.data.pagination?.total_pages || 1);
  $('#page-info').textContent = `Página ${state.page} de ${state.pages}`;
}

// Logs
$('#btnLogs').addEventListener('click', ()=>logs(1));
async function logs(page=1){
  const per = $('#logs_per').value || 10;
  const r = await fetch(`${API}/logs.php?per_page=${per}&page=${page}`);
  const data = await r.json();
  const wrap = $('#logs'); wrap.innerHTML = '';

  if(!data.success){ wrap.innerHTML = `<pre class="pre">${escapeHTML(JSON.stringify(data,null,2))}</pre>`; return; }

  (data.data.items || []).forEach(l=>{
    const div = document.createElement('div');
    div.className = 'log';
    let payload = '';
    try{ payload = l.payload ? JSON.stringify(JSON.parse(l.payload), null, 2) : ''; }catch(e){}
    div.innerHTML = `
      <div><strong>${l.acao}</strong> — ${l.entidade} #${l.entidade_id ?? '-'}</div>
      <div class="meta">${l.created_at} • ${l.ip_address ?? ''}</div>
      ${payload ? `<pre class="pre">${escapeHTML(payload)}</pre>` : ''}
    `;
    wrap.appendChild(div);
  });
}

// utils
function escapeHTML(s){ return s.replace(/[&<>"']/g, (m)=>({ '&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;' }[m])); }

// inicial
list(); logs();
