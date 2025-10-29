<?php
// index.php
// VIP Vehicle Info — Single-file PHP + Tailwind website that proxies requests to
// https://vehicle-eight-vert.vercel.app/api?rc=RCNUMBER
// Upload this file to any PHP-capable host (PHP 7.2+ recommended).

// If this is an AJAX POST, act as API proxy and return JSON
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['rc'])) {
    header('Content-Type: application/json; charset=utf-8');

    $rc = strtoupper(trim($_POST['rc']));
    if ($rc === '') {
        echo json_encode(['ok' => false, 'error' => 'RC number is required']);
        exit;
    }

    $apiUrl = 'https://vehicle-eight-vert.vercel.app/api?rc=' . urlencode($rc);

    // Use cURL for robust fetching
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $apiUrl);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 8);
    curl_setopt($ch, CURLOPT_TIMEOUT, 18);
    curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
    // optional: set user agent
    curl_setopt($ch, CURLOPT_USERAGENT, 'VIP-Vehicle-Info/1.0');

    $resp = curl_exec($ch);
    $err = curl_error($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($resp === false || $err) {
        echo json_encode(['ok' => false, 'error' => 'Failed to connect to API: ' . $err]);
        exit;
    }

    // try decode the API response and repackage
    $data = json_decode($resp, true);
    if ($data === null) {
        // not a json response
        echo json_encode(['ok' => false, 'error' => 'Invalid response from remote API', 'raw' => $resp]);
        exit;
    }

    // return the API response as-is but wrapped in ok:true
    echo json_encode(['ok' => true, 'api' => $data]);
    exit;
}
?><!doctype html>

<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>VIP Vehicle Info</title>
  <meta name="description" content="Search RC / vehicle details instantly">
  <!-- Tailwind CDN (for quick demo) -->
  <script src="https://cdn.tailwindcss.com"></script>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
</head>
<body class="bg-gray-50 min-h-screen flex items-center justify-center p-4">
  <div class="w-full max-w-2xl">
    <div class="bg-white shadow-lg rounded-2xl p-6">
      <div class="flex items-center justify-between mb-4">
        <h1 class="text-2xl font-bold">VIP Vehicle Info</h1>
        <span class="text-sm text-gray-500">Powered by <span class="font-medium">vehicle-eight-vert API</span></span>
      </div><p class="text-sm text-gray-600 mb-4">Enter the RC / registration number (example: <code class="bg-gray-100 rounded px-1">KL43G1669</code>) and press Search.</p>

  <form id="searchForm" class="flex gap-2">
    <input id="rcInput" name="rc" autocomplete="off" required
           class="flex-1 px-4 py-3 rounded-lg border border-gray-200 focus:outline-none focus:ring-2 focus:ring-indigo-300" placeholder="Enter RC number (e.g. KL43G1669)">
    <button id="searchBtn" class="px-4 py-3 rounded-lg bg-indigo-600 text-white font-semibold hover:bg-indigo-700 flex items-center gap-2">
      <i class="fa fa-search"></i>
      <span>Search</span>
    </button>
  </form>

  <div id="message" class="mt-4"></div>

  <div id="result" class="mt-4 hidden"></div>

  <div class="mt-6 text-xs text-gray-400">Note: This site proxies requests to the remote API. Keep usage polite to avoid rate-limits.</div>
</div>

<footer class="text-center text-sm text-gray-500 mt-4">Made by Raees King • VIP</footer>

  </div><script>
const form = document.getElementById('searchForm');
const rcInput = document.getElementById('rcInput');
const message = document.getElementById('message');
const result = document.getElementById('result');
const searchBtn = document.getElementById('searchBtn');

function showMessage(html, type='info'){
  message.innerHTML = `<div class=\"p-3 rounded-lg ${type==='error'? 'bg-red-50 text-red-700' : 'bg-blue-50 text-blue-700'}\">${html}</div>`;
}

function renderDetails(apiData){
  // apiData is the JSON returned by remote API (inside api property)
  const details = apiData.details || {};
  const rc = apiData.rc || '';

  const rows = [
    ['RC Number', rc],
    ['Owner', details['Owner Name'] || 'N/A'],
    ['Maker / Model', details['Maker Model'] || 'N/A'],
    ['Fuel Type', details['Fuel Type'] || 'N/A'],
    ['Registered RTO', details['Registered RTO'] || 'N/A'],
    ['Registration Date', details['Registration Date'] || 'N/A'],
    ['Tax Upto', details['Tax Upto'] || 'N/A'],
    ['Fitness Upto', details['Fitness Upto'] || 'N/A'],
    ['PUC Upto', details['PUC Upto'] || 'N/A'],
    ['Insurance Company', details['Insurance Company'] || 'N/A'],
    ['Insurance Upto', details['Insurance Upto'] || 'N/A'],
    ['Contact', details['Phone'] || 'N/A'],
    ['Address', details['Address'] || 'N/A']
  ];

  let html = `
    <div class="bg-white border border-gray-100 rounded-xl p-4 shadow">
      <div class="flex items-center justify-between mb-3">
        <h2 class="text-lg font-semibold">Vehicle Information</h2>
        <span class="text-sm text-gray-500">RC: <code class="bg-gray-100 px-2 py-0.5 rounded">${rc}</code></span>
      </div>
      <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
  `;

  for (const [label, value] of rows){
    html += `<div class="p-3 bg-gray-50 rounded">\n  <div class=\"text-xs text-gray-500\">${label}</div>\n  <div class=\"text-sm font-medium\">${value}</div>\n</div>`;
  }

  html += `</div><div class=\"mt-4 text-right text-xs text-gray-400\">Made by @MalikUzairMk</div></div>`;

  result.innerHTML = html;
  result.classList.remove('hidden');
}

form.addEventListener('submit', async (e) =>{
  e.preventDefault();
  result.classList.add('hidden');
  message.innerHTML = '';

  const rc = rcInput.value.trim();
  if (!rc){
    showMessage('Please enter an RC number.', 'error');
    return;
  }

  // disable
  searchBtn.disabled = true;
  searchBtn.classList.add('opacity-60');
  showMessage('<i class="fa fa-spinner fa-spin"></i> Fetching details...');

  try{
    const formData = new FormData();
    formData.append('rc', rc);

    const resp = await fetch(location.href, { method: 'POST', body: formData });
    const json = await resp.json();

    if (!json.ok){
      showMessage(json.error || 'Failed to fetch data', 'error');
    } else {
      // json.api contains remote API response
      if (!json.api || !json.api.details){
        showMessage('No details found for that RC number.', 'error');
      } else {
        message.innerHTML = '';
        renderDetails(json.api);
      }
    }
  } catch (err){
    showMessage('Error: ' + err.message, 'error');
  } finally{
    searchBtn.disabled = false;
    searchBtn.classList.remove('opacity-60');
  }
});

// allow Enter key on input to submit
rcInput.addEventListener('keydown', (e)=>{ if (e.key === 'Enter') form.requestSubmit(); });
</script></body>
</html>