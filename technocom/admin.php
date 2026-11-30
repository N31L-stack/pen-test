<?php
declare(strict_types=1);

require __DIR__ . '/api/bootstrap.php';
start_admin_session();

if (!is_admin_authenticated()) {
    header('Location: index.html#portal');
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Consultation Admin - Technocom Lab</title>
  <style>
    * { box-sizing: border-box; }
    body { margin: 0; padding: 24px; color: #263445; background: #f2f5f8; font: 14px Arial, sans-serif; }
    main { max-width: 1180px; margin: 0 auto; padding: 24px; background: #fff; border: 1px solid #c8d6e4; border-radius: 6px; }
    header, .toolbar, .pagination { display: flex; align-items: center; justify-content: space-between; gap: 12px; flex-wrap: wrap; }
    h1 { margin: 0 0 6px; color: #1f3c68; font-size: 24px; }
    p { margin: 0 0 20px; color: #555; }
    button, a.button { display: inline-block; padding: 9px 13px; border: 1px solid #0c6bb8; border-radius: 4px; color: #fff; background: #0c6bb8; font: inherit; text-decoration: none; cursor: pointer; }
    button:disabled { opacity: .55; cursor: not-allowed; }
    input { min-width: 230px; padding: 9px; border: 1px solid #aebdca; border-radius: 4px; font: inherit; }
    .table-wrap { margin-top: 16px; overflow-x: auto; }
    table { width: 100%; border-collapse: collapse; }
    th, td { padding: 9px; border: 1px solid #ccd5de; text-align: left; vertical-align: top; }
    th { color: #173a62; background: #e8f0f7; white-space: nowrap; }
    td { overflow-wrap: anywhere; }
    .status { min-height: 22px; margin-top: 12px; color: #444; }
    .pagination { justify-content: flex-end; margin-top: 14px; }
    @media (max-width: 600px) { body { padding: 10px; } main { padding: 14px; } input { min-width: 100%; } }
  </style>
</head>
<body>
  <main>
    <header>
      <div>
        <h1>Consultation Inquiries</h1>
        <p>Signed in as <strong><?= htmlspecialchars($_SESSION['admin_username'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></strong></p>
      </div>
      <div>
        <a class="button" href="index.html#portal">Operations Portal</a>
        <button type="button" id="logout-button">Log Out</button>
      </div>
    </header>

    <form class="toolbar" id="search-form">
      <label for="query">Search submitted consultations</label>
      <input id="query" name="q" type="search" maxlength="200" placeholder="Name, email, address, or system" />
      <button type="submit">Search</button>
    </form>

    <div class="status" id="status" role="status" aria-live="polite"></div>
    <div class="table-wrap">
      <table>
        <thead>
          <tr>
            <th>ID</th><th>Submitted</th><th>Name</th><th>Email</th>
            <th>Address</th><th>Product / System</th><th>Consent</th>
          </tr>
        </thead>
        <tbody id="inquiries-body"></tbody>
      </table>
    </div>
    <div class="pagination">
      <button type="button" id="previous-page">Previous</button>
      <span id="page-label"></span>
      <button type="button" id="next-page">Next</button>
    </div>
  </main>
  <script>
    const body = document.getElementById('inquiries-body');
    const status = document.getElementById('status');
    const queryInput = document.getElementById('query');
    const previousButton = document.getElementById('previous-page');
    const nextButton = document.getElementById('next-page');
    let currentPage = 1;
    let totalPages = 1;

    function addCell(row, value) {
      const cell = document.createElement('td');
      cell.textContent = value == null ? '' : String(value);
      row.appendChild(cell);
    }

    async function loadInquiries() {
      status.textContent = 'Loading consultations...';
      const params = new URLSearchParams({ page: String(currentPage), q: queryInput.value.trim() });
      try {
        const response = await fetch('api/admin-inquiries.php?' + params.toString(), {
          headers: { Accept: 'application/json' }
        });
        const result = await response.json();
        if (response.status === 401) {
          window.location.href = 'index.html#portal';
          return;
        }
        if (!response.ok) throw new Error(result.error || 'Unable to load consultations.');

        body.replaceChildren();
        result.inquiries.forEach((inquiry) => {
          const row = document.createElement('tr');
          addCell(row, inquiry.id);
          addCell(row, inquiry.created_at);
          addCell(row, inquiry.name);
          addCell(row, inquiry.email);
          addCell(row, inquiry.address);
          addCell(row, inquiry.product);
          addCell(row, Number(inquiry.privacy_consent) === 1 ? 'Yes' : 'No');
          body.appendChild(row);
        });
        if (result.inquiries.length === 0) {
          const row = document.createElement('tr');
          const cell = document.createElement('td');
          cell.colSpan = 7;
          cell.textContent = 'No consultation inquiries found.';
          row.appendChild(cell);
          body.appendChild(row);
        }

        totalPages = Math.max(1, Math.ceil(result.total / result.page_size));
        document.getElementById('page-label').textContent =
          'Page ' + currentPage + ' of ' + totalPages + ' (' + result.total + ' total)';
        previousButton.disabled = currentPage <= 1;
        nextButton.disabled = currentPage >= totalPages;
        status.textContent = '';
      } catch (error) {
        status.textContent = error.message || 'Unable to load consultations.';
      }
    }

    document.getElementById('search-form').addEventListener('submit', (event) => {
      event.preventDefault();
      currentPage = 1;
      loadInquiries();
    });
    previousButton.addEventListener('click', () => {
      if (currentPage > 1) { currentPage -= 1; loadInquiries(); }
    });
    nextButton.addEventListener('click', () => {
      if (currentPage < totalPages) { currentPage += 1; loadInquiries(); }
    });
    document.getElementById('logout-button').addEventListener('click', async () => {
      try {
        const response = await fetch('api/admin-logout.php', { method: 'POST' });
        const result = await response.json();
        if (!response.ok) throw new Error(result.error || 'Unable to sign out.');
        window.location.href = 'index.html#portal';
      } catch (error) {
        status.textContent = error.message || 'Unable to sign out.';
      }
    });

    loadInquiries();
  </script>
</body>
</html>
