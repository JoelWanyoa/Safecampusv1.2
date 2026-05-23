<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8" />
<meta name="viewport" content="width=device-width,initial-scale=1" />
<title>OCR Extractor — Multi-page PDF, Tables & Field Extraction</title>

<!-- FontAwesome -->
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

<!-- PDF.js (for rendering PDF pages) -->
<script src="https://cdnjs.cloudflare.com/ajax/libs/pdf.js/3.11.469/pdf.min.js"></script>

<!-- Tesseract.js -->
<script src="https://cdn.jsdelivr.net/npm/tesseract.js@v4.0.2/dist/tesseract.min.js"></script>

<style>
  :root{
    --accent1:#4f46e5; --accent2:#7c3aed; --muted:#64748b;
  }
  *{box-sizing:border-box}
  body{font-family:Inter, system-ui, -apple-system, "Segoe UI", Roboto, sans-serif; background: linear-gradient(135deg,#667eea,#764ba2); padding:24px; min-height:100vh; color:#0f172a}
  .app{max-width:1100px;margin:0 auto;background:#fff;border-radius:16px;overflow:hidden;box-shadow:0 20px 60px rgba(0,0,0,.25)}
  header{background:linear-gradient(135deg,var(--accent1),var(--accent2));color:#fff;padding:28px;text-align:center}
  header h1{margin:0;font-size:1.6rem}
  .grid{display:grid;grid-template-columns:1fr 1fr;gap:0}
  @media(max-width:900px){.grid{grid-template-columns:1fr}}
  .panel{padding:20px}
  .upload-area{border:2px dashed #e2e8f0;border-radius:12px;padding:18px;text-align:center;cursor:pointer;background:#f8fafc}
  .upload-area.drag{background:#eaf6ff;border-color:var(--accent1)}
  .file-preview{display:flex;gap:12px;align-items:center;margin-top:12px}
  .thumb{width:120px;height:80px;border-radius:8px;object-fit:cover;border:1px solid #e2e8f0}
  .controls{margin-top:12px;display:flex;gap:8px;flex-wrap:wrap}
  button{background:linear-gradient(135deg,var(--accent1),var(--accent2));border:none;color:#fff;padding:10px 14px;border-radius:10px;cursor:pointer;font-weight:600}
  button.ghost{background:#f1f5f9;color:var(--muted);border:1px solid #e2e8f0}
  .progress{margin-top:12px}
  .bar{height:10px;background:#e6eefc;border-radius:6px;overflow:hidden}
  .bar > .fill{height:100%;width:0;background:linear-gradient(90deg,#06b6d4,#4f46e5)}
  .status{display:flex;justify-content:space-between;font-size:.9rem;color:var(--muted);margin-top:8px}
  .results{padding:20px;background:#fff;border-left:1px solid #eef2ff}
  .hidden{display:none}
  .extracted-text{white-space:pre-wrap;background:#f8fafc;padding:12px;border-radius:8px;border:1px solid #e6eefc;max-height:320px;overflow:auto;margin-top:12px;font-family:monospace}
  .stats{display:flex;gap:8px;margin-top:12px;flex-wrap:wrap}
  .stat{background:#fff;border:1px solid #eef2ff;padding:10px;border-radius:8px;text-align:center;min-width:100px}
  .small{font-size:.85rem;color:var(--muted)}
  .language-badges{margin-top:10px;display:flex;gap:6px;flex-wrap:wrap}
  .badge{background:#e6f0ff;color:#064e9b;padding:6px 8px;border-radius:999px;font-weight:600}
  .table-preview{margin-top:12px;border-radius:8px;border:1px solid #e6eefc;padding:8px;background:#fff;overflow:auto;max-height:240px}
  table{border-collapse:collapse;width:100%}
  table td, table th{border:1px solid #eef2ff;padding:6px;text-align:left;font-size:.85rem}
  .fields{margin-top:12px;display:grid;grid-template-columns:1fr 1fr;gap:10px}
  .field-card{background:#f8fafc;padding:10px;border-radius:8px;border:1px solid #e6eefc}
  .api-area{margin-top:12px;display:flex;gap:8px;align-items:center}
  input, select, textarea{padding:10px;border-radius:8px;border:1px solid #e6eefc;width:100%}
  .page-list{margin-top:12px;display:flex;gap:6px;flex-wrap:wrap}
  .page-btn{background:#fff;border:1px solid #eef2ff;padding:6px 8px;border-radius:6px;cursor:pointer}
  .small-muted{font-size:.85rem;color:var(--muted)}
</style>
</head>
<body>
  <div class="app">
    <header>
      <h1><i class="fas fa-file-invoice"></i> OCR Extractor — PDF multi-page, tables & field extraction</h1>
      <div class="small" style="margin-top:6px">Upload images or PDFs. Tables and fields (names, dates, IDs) are auto-detected. Optional OpenAI fallback for better parsing.</div>
    </header>

    <div class="grid">
      <!-- Left: Upload & options -->
      <div class="panel">
        <h3>Upload file</h3>

        <div id="uploadArea" class="upload-area" title="Click to choose or drag & drop">
          <div style="font-size:28px;color:var(--accent1)"><i class="fas fa-cloud-upload-alt"></i></div>
          <div style="font-weight:700;margin-top:6px">Drag & drop or click to upload</div>
          <div class="small-muted" style="margin-top:6px">Supports: JPG/PNG/TIFF/BMP/PDF</div>
          <input id="fileInput" type="file" accept=".jpg,.jpeg,.png,.tiff,.tif,.bmp,.pdf" class="hidden" />
        </div>

        <div id="filePreview" class="file-preview hidden">
          <img id="thumb" class="thumb" src="" alt="preview" />
          <div style="flex:1">
            <div id="fileName" style="font-weight:700">file name</div>
            <div id="fileMeta" class="small-muted">file meta</div>
            <div class="page-list" id="pageList"></div>
          </div>
        </div>

        <div style="margin-top:12px">
          <label class="small-muted">OCR language</label>
          <select id="languageSelect">
            <option value="eng" selected>English</option>
            <option value="spa">Spanish</option>
            <option value="fra">French</option>
            <option value="deu">German</option>
            <option value="chi_sim">Chinese (Simplified)</option>
            <option value="jpn">Japanese</option>
            <option value="kor">Korean</option>
            <option value="ara">Arabic</option>
            <option value="hin">Hindi</option>
            <option value="rus">Russian</option>
          </select>
        </div>

        <div class="controls">
          <button id="startOcrBtn"><i class="fas fa-magic"></i> Start OCR (all pages)</button>
          <button id="extractTablesBtn" class="ghost"><i class="fas fa-table"></i> Extract Tables</button>
          <button id="fieldsBtn" class="ghost"><i class="fas fa-user-check"></i> Extract Fields</button>
          <button id="clearBtn" class="ghost"><i class="fas fa-trash"></i> Clear</button>
        </div>

        <div class="progress" id="progressArea" style="display:none">
          <div class="bar"><div class="fill" id="progressFill"></div></div>
          <div class="status"><div id="progressMsg">Ready</div><div id="progressPct">0%</div></div>
        </div>

        <div style="margin-top:12px">
          <label class="small-muted">OpenAI API key (optional)</label>
          <div class="api-area">
            <input id="openAiKey" placeholder="Paste API key here (optional)" />
            <button id="aiParseBtn" class="ghost" title="Use OpenAI to improve extraction">Use OpenAI</button>
          </div>
          <div class="small-muted" style="margin-top:6px">If provided, the page will call OpenAI to refine field extraction. This is optional — local heuristics run regardless.</div>
        </div>

        <div style="margin-top:12px" class="small-muted">Notes: PDF pages are rendered in-browser using PDF.js and OCR'd page-by-page. Table parsing and field extraction use heuristics (regex + simple patterns). OpenAI fallback is optional for better accuracy.</div>
      </div>

      <!-- Right: Results -->
      <div class="panel results">
        <h3>Results</h3>

        <div class="stats">
          <div class="stat">
            <div style="font-size:1.1rem;font-weight:700" id="totalWords">0</div>
            <div class="small">Words</div>
          </div>
          <div class="stat">
            <div style="font-size:1.1rem;font-weight:700" id="totalChars">0</div>
            <div class="small">Characters</div>
          </div>
          <div class="stat">
            <div style="font-size:1.1rem;font-weight:700" id="totalPages">0</div>
            <div class="small">Pages OCR'd</div>
          </div>
          <div class="stat">
            <div style="font-size:1.1rem;font-weight:700" id="avgConfidence">0%</div>
            <div class="small">Avg Confidence</div>
          </div>
        </div>

        <div style="margin-top:12px">
          <label class="small-muted">Detected languages</label>
          <div class="language-badges" id="languageBadges"></div>
        </div>

        <div style="margin-top:12px">
          <div style="display:flex;gap:8px">
            <button id="downloadAllTxt" class="ghost"><i class="fas fa-download"></i> Download All Text (.txt)</button>
            <button id="downloadCsvTables" class="ghost"><i class="fas fa-file-csv"></i> Download Tables (.csv)</button>
          </div>
        </div>

        <div id="extractedTextContainer" class="extracted-text" style="margin-top:12px">No OCR results yet.</div>

        <div id="tableContainer" class="table-preview hidden"></div>

        <div style="margin-top:12px" class="fields" id="fieldsContainer"></div>
      </div>
    </div>
  </div>

<script>
/* -------------------------------------------------------
  Advanced OCR extractor
  - Uses PDF.js to render PDFs
  - Uses Tesseract.js for OCR (page-by-page)
  - Heuristic table extractor (converts to CSV)
  - Heuristic field extraction for Name / Date / ID
  - Optional "OpenAI" refine call if user provides API key
---------------------------------------------------------*/

const uploadArea = document.getElementById('uploadArea');
const fileInput = document.getElementById('fileInput');
const filePreview = document.getElementById('filePreview');
const thumb = document.getElementById('thumb');
const fileNameEl = document.getElementById('fileName');
const fileMeta = document.getElementById('fileMeta');
const pageList = document.getElementById('pageList');

const languageSelect = document.getElementById('languageSelect');
const startOcrBtn = document.getElementById('startOcrBtn');
const extractTablesBtn = document.getElementById('extractTablesBtn');
const fieldsBtn = document.getElementById('fieldsBtn');
const clearBtn = document.getElementById('clearBtn');

const progressArea = document.getElementById('progressArea');
const progressFill = document.getElementById('progressFill');
const progressMsg = document.getElementById('progressMsg');
const progressPct = document.getElementById('progressPct');

const totalWordsEl = document.getElementById('totalWords');
const totalCharsEl = document.getElementById('totalChars');
const totalPagesEl = document.getElementById('totalPages');
const avgConfidenceEl = document.getElementById('avgConfidence');
const languageBadges = document.getElementById('languageBadges');

const extractedTextContainer = document.getElementById('extractedTextContainer');
const tableContainer = document.getElementById('tableContainer');
const fieldsContainer = document.getElementById('fieldsContainer');

const downloadAllTxt = document.getElementById('downloadAllTxt');
const downloadCsvTables = document.getElementById('downloadCsvTables');

const openAiKeyInput = document.getElementById('openAiKey');
const aiParseBtn = document.getElementById('aiParseBtn');

let currentFile = null;
let pdfDoc = null;
let pagesCanvases = []; // {pageNum, canvas}
let ocrResults = []; // per page { pageNum, text, confidence, wordsCount }
let tesseractWorker = null;
let extractedTables = []; // array of {page, table: array of rows}
let extractedFields = {}; // { names:[], dates:[], ids:[] }

/* ---------- Setup drag/drop and file input ---------- */
uploadArea.addEventListener('click',()=>fileInput.click());
uploadArea.addEventListener('dragover',(e)=>{e.preventDefault(); uploadArea.classList.add('drag')});
uploadArea.addEventListener('dragleave',()=>uploadArea.classList.remove('drag'));
uploadArea.addEventListener('drop',async (e)=>{ e.preventDefault(); uploadArea.classList.remove('drag'); if(e.dataTransfer.files.length) handleFile(e.dataTransfer.files[0]); });

fileInput.addEventListener('change', (e)=>{ if(e.target.files.length) handleFile(e.target.files[0]); });

clearBtn.addEventListener('click', clearAll);

/* ---------- Initialize tesseract worker (lazy) ---------- */
async function initTesseract(){
  if(tesseractWorker) return tesseractWorker;
  tesseractWorker = Tesseract.createWorker({
    logger: m=>{
      // show general progress messages
      if(m.status) {
        progressMsg.textContent = m.status;
      }
      if(typeof m.progress !== 'undefined'){
        const pct = Math.round(m.progress*100);
        progressFill.style.width = pct+'%';
        progressPct.textContent = pct+'%';
      }
    }
  });
  await tesseractWorker.load();
  return tesseractWorker;
}

/* ---------- Handle file (image/pdf) ---------- */
async function handleFile(file){
  clearAll();
  currentFile = file;
  filePreview.classList.remove('hidden');
  fileNameEl.textContent = file.name;
  fileMeta.textContent = `${formatBytes(file.size)} • ${file.type || 'unknown'}`;

  // Show thumb preview for images (or blank for PDF)
  if(file.type.startsWith('image/')){
    const url = URL.createObjectURL(file);
    thumb.src = url;
    await new Promise(r=>thumb.decode().then(r).catch(r));
    URL.revokeObjectURL(url);
    pageList.innerHTML = '';
  } else if(file.type === 'application/pdf' || file.name.toLowerCase().endsWith('.pdf')){
    thumb.src = ''; // no image
    // load pdf
    const arrayBuffer = await file.arrayBuffer();
    await loadPdf(arrayBuffer);
  } else {
    thumb.src = '';
  }

  // enable buttons
  startOcrBtn.disabled = false;
  extractTablesBtn.disabled = false;
  fieldsBtn.disabled = false;
}

/* ---------- PDF.js rendering ---------- */
async function loadPdf(arrayBuffer){
  pageList.innerHTML = '';
  pdfDoc = await pdfjsLib.getDocument({data: arrayBuffer}).promise;
  pageList.innerHTML = '';
  for(let i=1;i<=pdfDoc.numPages;i++){
    const btn = document.createElement('button');
    btn.className='page-btn';
    btn.textContent = 'Page '+i;
    btn.onclick = ()=>scrollToPageCanvas(i);
    pageList.appendChild(btn);
  }
}

/* ---------- Scroll to canvas (if rendered) ---------- */
function scrollToPageCanvas(pageNum){
  const found = pagesCanvases.find(p=>p.pageNum===pageNum);
  if(found){
    found.canvas.scrollIntoView({behavior:'smooth',block:'center'});
  }
}

/* ---------- Start OCR across pages ---------- */
startOcrBtn.addEventListener('click', async ()=>{
  if(!currentFile) return alert('Upload an image or PDF first.');
  progressArea.style.display = 'block';
  progressMsg.textContent = 'Preparing OCR engine...';
  progressPct.textContent = '0%';
  progressFill.style.width = '0%';

  const worker = await initTesseract();
  const lang = languageSelect.value;
  progressMsg.textContent = 'Loading language...';
  await worker.loadLanguage(lang);
  await worker.initialize(lang);

  ocrResults = [];
  extractedTables = [];
  extractedFields = {};

  if(currentFile.type === 'application/pdf' || currentFile.name.toLowerCase().endsWith('.pdf')){
    // Render pages and OCR each
    const numPages = pdfDoc.numPages;
    pagesCanvases = [];
    totalPagesEl.textContent = '0';
    for(let p=1;p<=numPages;p++){
      progressMsg.textContent = `Rendering page ${p}/${numPages}...`;
      const page = await pdfDoc.getPage(p);
      const viewport = page.getViewport({scale:1.5});
      const canvas = document.createElement('canvas');
      canvas.width = viewport.width;
      canvas.height = viewport.height;
      const ctx = canvas.getContext('2d');
      await page.render({canvasContext: ctx, viewport}).promise;
      pagesCanvases.push({pageNum:p, canvas});

      // run OCR on canvas
      progressMsg.textContent = `OCR page ${p}/${numPages}...`;
      const {data} = await worker.recognize(canvas, {}, (m)=>{
        // internal logger
      });
      const text = data.text || '';
      const conf = Math.round(data.confidence || 0);
      const words = (text.match(/\S+/g)||[]).length;
      ocrResults.push({page:p, text, confidence:conf, words});
      // keep a small delay to keep UI responsive
      await new Promise(r=>setTimeout(r,50));
      totalPagesEl.textContent = String(ocrResults.length);
      progressFill.style.width = String(Math.round((p/numPages)*100))+'%';
      progressPct.textContent = Math.round((p/numPages)*100)+'%';
    }
  } else if(currentFile.type.startsWith('image/')){
    // Single image file — render into canvas and OCR
    const imgURL = URL.createObjectURL(currentFile);
    const img = new Image();
    img.src = imgURL;
    await img.decode().catch(()=>{});
    const canvas = document.createElement('canvas');
    canvas.width = img.naturalWidth;
    canvas.height = img.naturalHeight;
    const ctx = canvas.getContext('2d');
    ctx.drawImage(img,0,0);
    pagesCanvases = [{pageNum:1, canvas}];

    progressMsg.textContent = 'Performing OCR...';
    const {data} = await worker.recognize(canvas);
    const text = data.text || '';
    const conf = Math.round(data.confidence || 0);
    const words = (text.match(/\S+/g)||[]).length;
    ocrResults = [{page:1,text,confidence:conf,words}];
    totalPagesEl.textContent = '1';
    URL.revokeObjectURL(imgURL);
    progressFill.style.width = '100%';
    progressPct.textContent = '100%';
  } else {
    alert('Unsupported file type for OCR.');
    progressArea.style.display = 'none';
    return;
  }

  // Aggregate and display
  displayOcrResults();
  progressMsg.textContent = 'Done';
  progressPct.textContent = '100%';
  progressFill.style.width = '100%';
  // terminate worker to free memory (optional)
  // await worker.terminate();
});

/* ---------- Display OCR aggregated results ---------- */
function displayOcrResults(){
  // aggregate texts
  const fullText = ocrResults.map(r=>`--- Page ${r.page} ---\n${r.text}`).join('\n\n');
  extractedTextContainer.textContent = fullText || 'No text extracted.';
  const totalWords = ocrResults.reduce((s,r)=>s+r.words,0);
  const totalChars = fullText.length;
  const avgConfidence = ocrResults.length ? Math.round(ocrResults.reduce((s,r)=>s+r.confidence,0)/ocrResults.length) : 0;

  totalWordsEl.textContent = totalWords;
  totalCharsEl.textContent = totalChars;
  avgConfidenceEl.textContent = avgConfidence + '%';
  totalPagesEl.textContent = ocrResults.length;
  languageBadges.innerHTML = `<span class="badge">${languageSelect.selectedOptions[0].text}</span>`;

  // show canvases under preview (for user to visually confirm)
  // first remove any existing canvas previews in the preview area then append small ones
  // we will show only the first canvas as thumbnail
  if(pagesCanvases.length){
    const first = pagesCanvases[0].canvas;
    const thumbUrl = first.toDataURL('image/png');
    thumb.src = thumbUrl;
  }

  // Auto-run table extraction & field extraction heuristics
  extractedTables = extractTablesFromMultiPage(ocrResults);
  renderTables();
  extractedFields = extractFieldsFromText(fullText);
  renderFields();
}

/* ---------- Table extraction heuristics ---------- */
function extractTablesFromText(text){
  // Very simple detection: find contiguous blocks where lines have multiple columns
  // Strategy:
  // - Split text into lines
  // - For each block of lines (>=2 lines) check splitting by two or more spaces or consistent whitespace counts
  // - If more than half the lines in block split into >=2 tokens with same token count, treat as table
  const lines = text.split(/\r?\n/).map(l=>l.trim()).filter(l=>l.length>0);
  const tables = [];

  // naive sliding window: find runs of lines where many have multiple columns
  let block = [];
  for(let i=0;i<lines.length;i++){
    block.push(lines[i]);
    // if block bigger than 6 lines or next line is empty or last line
    if(block.length>=2){
      // test block
      const splits = block.map(l=>{
        // split by 2+ spaces or tab
        const parts = l.split(/\s{2,}|\t/).map(p=>p.trim()).filter(Boolean);
        return parts;
      });
      const counts = splits.map(s=>s.length);
      const majorityCount = mode(counts);
      if(majorityCount>=2){
        // build table rows using that majorityCount by splitting with 2+ spaces
        const rows = splits.map(parts=>{
          // if parts length equals majorityCount keep, else try to further split by single spaces to fill
          if(parts.length===majorityCount) return parts;
          // fallback: split by single space into tokens and chunk into majorityCount length if possible
          const simpleParts = blockLineToColumns(parts.join(' '), majorityCount);
          return simpleParts;
        });
        tables.push({rows});
        block = [];
      } else if(block.length>6){
        block.shift(); // slide window
      }
    }
  }
  return tables;
}

function extractTablesFromMultiPage(results){
  const tables = [];
  results.forEach(r=>{
    const t = extractTablesFromText(r.text);
    t.forEach(tbl=>tables.push({page:r.page, table:tbl.rows}));
  });
  return tables;
}

/* helper: best effort chunk */
function blockLineToColumns(line, nCols){
  const tokens = line.split(/\s+/).filter(Boolean);
  if(tokens.length<=nCols) return tokens.concat(Array(nCols-tokens.length).fill(''));
  // chunk tokens into nCols: greedy
  const per = Math.ceil(tokens.length/nCols);
  const cols = [];
  for(let i=0;i<nCols;i++){
    const start=i*per;
    cols.push(tokens.slice(start, start+per).join(' '));
  }
  return cols;
}

function mode(arr){
  const freq = {};
  arr.forEach(x=>freq[x]=(freq[x]||0)+1);
  let best=null, bestN=0;
  Object.entries(freq).forEach(([k,v])=>{ if(v>bestN){best=k;bestN=v;} });
  return best?Number(best):0;
}

/* ---------- Field extraction heuristics ---------- */
function extractFieldsFromText(text){
  const names = heuristicNames(text);
  const dates = extractDates(text);
  const ids = extractIDs(text);
  return {names, dates, ids};
}

/* Heuristic name detection:
   - lines with "Name", "Full Name", "Applicant", etc.
   - or sequences of 2-4 capitalized words (approx)
*/
function heuristicNames(text){
  const lines = text.split(/\r?\n/);
  const found = new Set();

  // explicit labels
  const labelRegex = /\b(full\s*name|name|applicant|candidate|employee)\b[:\s-]{0,3}(.{2,60})/i;
  lines.forEach(l=>{
    const m = l.match(labelRegex);
    if(m && m[2]){
      const name = cleanName(m[2]);
      if(name) found.add(name);
    }
  });

  // NER-ish: look for sequences of capitalized words
  const namePattern = /\b([A-Z][a-z]{2,}(?:\s+[A-Z][a-z]{2,}){1,3})\b/g;
  let match;
  while((match = namePattern.exec(text)) !== null){
    found.add(cleanName(match[1]));
  }
  return Array.from(found).slice(0,8);
}
function cleanName(s){ return s.replace(/[^A-Za-z\s\.\-]/g,'').trim(); }

/* Dates detection (many formats) */
function extractDates(text){
  const patterns = [
    // dd/mm/yyyy or d/m/yyyy
    /\b([0-3]?\d[\/\-][0-1]?\d[\/\-](?:\d{4}|\d{2}))\b/g,
    // yyyy-mm-dd
    /\b(\d{4}[\/\-](?:0?[1-9]|1[0-2])[\/\-](?:0?[1-9]|[12]\d|3[01]))\b/g,
    // Month dd, yyyy
    /\b(January|February|March|April|May|June|July|August|September|October|November|December)\s+\d{1,2},\s*\d{4}\b/gi,
    // abbreviated months
    /\b(Jan|Feb|Mar|Apr|May|Jun|Jul|Aug|Sep|Sept|Oct|Nov|Dec)\.?\s+\d{1,2},\s*\d{4}\b/gi
  ];
  const found = new Set();
  patterns.forEach(p=>{
    let m;
    while((m=p.exec(text))!==null) found.add(m[0]);
  });
  return Array.from(found).slice(0,10);
}

/* ID extraction heuristics: numeric patterns, passport-like, or labeled */
function extractIDs(text){
  const found = new Set();
  const lines = text.split(/\r?\n/);
  const idLabel = /\b(id|id no|id number|id#|passport|pp no|national id|national)\b[:\s\-]{0,3}([A-Z0-9\-\/]{4,30})/i;
  lines.forEach(l=>{
    const m = l.match(idLabel);
    if(m && m[2]) found.add(m[2].trim());
  });
  // fallback: long digit sequences
  const digitPattern = /\b(\d{6,14})\b/g;
  let mm;
  while((mm = digitPattern.exec(text))!==null) found.add(mm[1]);
  return Array.from(found).slice(0,10);
}

/* ---------- Render tables & fields ---------- */
function renderTables(){
  if(!extractedTables || extractedTables.length===0){
    tableContainer.classList.add('hidden');
    return;
  }
  tableContainer.classList.remove('hidden');
  tableContainer.innerHTML = '';
  extractedTables.forEach((t, idx)=>{
    const title = document.createElement('div');
    title.innerHTML = `<strong>Table ${idx+1} (page ${t.page})</strong>`;
    tableContainer.appendChild(title);
    const table = document.createElement('table');
    // find max columns
    const maxCols = Math.max(...t.table.map(r=>r.length));
    const thead = document.createElement('tr');
    for(let c=0;c<maxCols;c++){
      const th = document.createElement('th'); th.textContent = `Col ${c+1}`; thead.appendChild(th);
    }
    table.appendChild(thead);
    t.table.forEach(row=>{
      const tr = document.createElement('tr');
      for(let c=0;c<maxCols;c++){
        const td = document.createElement('td'); td.textContent = row[c]||''; tr.appendChild(td);
      }
      table.appendChild(tr);
    });
    tableContainer.appendChild(table);
  });
}

/* download tables as CSV */
downloadCsvTables.addEventListener('click', ()=>{
  if(!extractedTables || extractedTables.length===0) return alert('No tables detected.');
  // combine by pages: produce a file with each table separated
  let csvParts = [];
  extractedTables.forEach((t, idx)=>{
    csvParts.push(`# Table ${idx+1} (page ${t.page})`);
    t.table.forEach(row=>{
      // escape commas by wrapping in quotes if needed
      const escaped = row.map(cell => `"${(String(cell||'')).replace(/"/g,'""')}"`);
      csvParts.push(escaped.join(','));
    });
    csvParts.push('\n');
  });
  const blob = new Blob([csvParts.join('\n')], {type:'text/csv'});
  const url = URL.createObjectURL(blob);
  const a = document.createElement('a'); a.href=url; a.download = (currentFile?currentFile.name.replace(/\.[^/.]+$/,''):'tables') + '_tables.csv';
  document.body.appendChild(a); a.click(); a.remove(); URL.revokeObjectURL(url);
});

/* render field cards */
function renderFields(){
  fieldsContainer.innerHTML = '';
  const names = extractedFields.names || [];
  const dates = extractedFields.dates || [];
  const ids = extractedFields.ids || [];

  const makeCard = (title, items)=>{
    const d = document.createElement('div'); d.className='field-card';
    const h = document.createElement('div'); h.innerHTML = `<strong>${title}</strong>`;
    d.appendChild(h);
    if(items.length===0){
      const p = document.createElement('div'); p.className='small-muted'; p.textContent='No matches';
      d.appendChild(p);
    } else {
      items.forEach(it=>{
        const p = document.createElement('div'); p.style.marginTop='6px'; p.textContent = it;
        d.appendChild(p);
      });
    }
    return d;
  };
  fieldsContainer.appendChild(makeCard('Names', names));
  fieldsContainer.appendChild(makeCard('Dates', dates));
  fieldsContainer.appendChild(makeCard('IDs', ids));
}

/* Simple download of all OCR text */
downloadAllTxt.addEventListener('click', ()=>{
  if(!ocrResults || ocrResults.length===0) return alert('Run OCR first.');
  const text = ocrResults.map(r=>`--- Page ${r.page} ---\n${r.text}`).join('\n\n');
  const blob = new Blob([text], {type:'text/plain'});
  const url = URL.createObjectURL(blob);
  const a = document.createElement('a'); a.href=url; a.download = (currentFile?currentFile.name.replace(/\.[^/.]+$/,''):'ocr')+'_all.txt'; document.body.appendChild(a); a.click(); a.remove(); URL.revokeObjectURL(url);
});

/* Manual trigger: extract tables only from existing OCR results */
extractTablesBtn.addEventListener('click', ()=>{
  if(!ocrResults || ocrResults.length===0) return alert('Run OCR first.');
  extractedTables = extractTablesFromMultiPage(ocrResults);
  renderTables();
});

/* Manual trigger: extract fields heuristically */
fieldsBtn.addEventListener('click', ()=>{
  if(!ocrResults || ocrResults.length===0) return alert('Run OCR first.');
  const text = ocrResults.map(r=>r.text).join('\n');
  extractedFields = extractFieldsFromText(text);
  renderFields();
});

/* ---------- Optional OpenAI refine (client-side fetch) ----------
   Note: This will send the extracted OCR text to OpenAI (if user supplies API key).
   Keep in mind CORS and billing; it's optional. If you don't want to use it, ignore.
-----------------------------------------------------------------*/
aiParseBtn.addEventListener('click', async ()=>{
  const key = openAiKeyInput.value.trim();
  if(!key) return alert('Paste your OpenAI API key to use the AI refine option.');
  if(!ocrResults || ocrResults.length===0) return alert('Run OCR first.');

  // prepare prompt
  const textSample = ocrResults.map(r=>`--- Page ${r.page} ---\n${r.text}`).join('\n\n');
  const prompt = `You are a JSON extraction assistant. From the following document text extract:
- full_names: array of likely full person names
- dates: array of detected dates in any format
- ids: array of likely identification numbers (passport, national id, invoice numbers)
Return only JSON with keys full_names, dates, ids. Document text follows:\n\n${textSample}`;

  // call OpenAI Chat Completions (example uses gpt-4o or gpt-4; adjust model as needed)
  progressMsg.textContent = 'Calling OpenAI to refine extraction...';
  try {
    const resp = await fetch('https://api.openai.com/v1/chat/completions', {
      method:'POST',
      headers:{
        'Content-Type':'application/json',
        'Authorization':`Bearer ${key}`
      },
      body: JSON.stringify({
        model:'gpt-4o-mini', // replace with desired model available to your key
        messages:[{role:'user', content:prompt}],
        temperature:0.0,
        max_tokens:600
      })
    });
    const data = await resp.json();
    if(data.error){
      alert('OpenAI error: '+(data.error.message||JSON.stringify(data.error)));
      return;
    }
    const assistantText = data.choices && data.choices[0] && data.choices[0].message && data.choices[0].message.content;
    // try to parse JSON from assistantText
    let parsed = null;
    try{
      // attempt to find first {...} substring
      const jsonStr = assistantText.slice(assistantText.indexOf('{'), assistantText.lastIndexOf('}')+1);
      parsed = JSON.parse(jsonStr);
    }catch(e){
      console.warn('Could not parse OpenAI JSON, falling back to heuristics',e);
      alert('OpenAI returned unexpected format — falling back to heuristics.');
    }
    if(parsed){
      extractedFields.names = parsed.full_names || [];
      extractedFields.dates = parsed.dates || [];
      extractedFields.ids = parsed.ids || [];
      renderFields();
      progressMsg.textContent = 'OpenAI refine complete';
    }
  }catch(err){
    console.error(err);
    alert('OpenAI request failed. See console for details.');
  }
});

/* ---------- Utilities ---------- */
function formatBytes(bytes){
  if(bytes===0) return '0 Bytes';
  const k=1024; const sizes=['Bytes','KB','MB','GB'];
  const i=Math.floor(Math.log(bytes)/Math.log(k));
  return parseFloat((bytes/Math.pow(k,i)).toFixed(2)) + ' ' + sizes[i];
}

/* Clear everything and reset UI */
function clearAll(){
  currentFile = null;
  pdfDoc = null;
  pagesCanvases = [];
  ocrResults = [];
  extractedTables = [];
  extractedFields = {};
  filePreview.classList.add('hidden');
  thumb.src = '';
  fileNameEl.textContent = '';
  fileMeta.textContent = '';
  pageList.innerHTML = '';
  extractedTextContainer.textContent = 'No OCR results yet.';
  tableContainer.classList.add('hidden'); tableContainer.innerHTML = '';
  fieldsContainer.innerHTML = '';
  totalWordsEl.textContent = '0';
  totalCharsEl.textContent = '0';
  totalPagesEl.textContent = '0';
  avgConfidenceEl.textContent = '0%';
  languageBadges.innerHTML = '';
  progressArea.style.display = 'none';
  progressFill.style.width = '0%';
  progressPct.textContent = '0%';
}

/* Basic helper: names detection fallback uses the first capitalized sequences found earlier - done in heuristicNames */

/* EOF */
</script>
</body>
</html>
