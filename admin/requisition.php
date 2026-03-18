<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: ../login.html");
    exit();
}
$page = 'requisition.php';
?>
<!doctype html>
<html lang="en">
  <head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Purchase Requisitions</title>
    <link rel="stylesheet" href="../css/dashboard.css" />
    <script src="https://unpkg.com/lucide@latest"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <link rel="icon" type="image/png" href="../img/logo.png" />
    <style>
      .item-row {
        display: grid;
        grid-template-columns: 2fr 1fr 1fr auto;
        gap: 10px;
        margin-bottom: 10px;
        align-items: center;
        background: #f9f9f9;
        padding: 8px;
        border-radius: 6px;
      }
      .remove-btn {
        color: #ef4444;
        cursor: pointer;
        font-weight: bold;
        padding: 4px;
      }
      .remove-btn:hover { color: #dc2626; }
    </style>
  </head>
  <body>
    <?php include '../includes/sidebar.php'; ?>

    <main class="main-content">
      <header class="page-header">
        <div class="header-left">
          <button class="mobile-menu-btn" id="mobileMenuBtn">
            <i data-lucide="menu"></i>
          </button>
          <div class="header-title">
            <h1>Purchase Requisitions</h1>
          </div>
        </div>
        <div class="header-right">
          <button class="action-btn" onclick="openReqModal()" style="background: var(--brand-green); color: white">
            <i data-lucide="plus-circle"></i> New Request
          </button>
        </div>
      </header>

      <div class="content-wrapper">
        <div class="content-card">
          <div class="card-header">
            <h2 class="card-title">My Requests</h2>
          </div>
          <div class="card-body">
            <div class="data-table" id="reqTable">
              <p style="text-align: center; padding: 20px">Loading requests...</p>
            </div>
          </div>
        </div>
      </div>
    </main>

    <script src="../js/dashboard.js"></script>
    <script>
      lucide.createIcons();
      let itemList = []; 

      async function loadReqs() {
        try {
          const res = await fetch("../api/requisition.php");
          const data = await res.json();

          if (data.status === "success" && data.data.length > 0) {
            const html = data.data.map(r => `
                <div class="table-row">
                    <div class="client-info">
                        <div class="client-avatar" style="background: #3b82f6; color: white;">RQ</div>
                        <div>
                            <span class="client-name">REQ #${r.id}</span>
                            <span class="client-detail">${r.remarks || "No remarks"}</span>
                        </div>
                    </div>
                    <div class="amount">${r.request_date}</div>
                    <div>
                        <span class="badge-status ${r.status === "Pending" ? "pending" : "approved"}">${r.status}</span>
                    </div>
                </div>
            `).join("");
            document.getElementById("reqTable").innerHTML = html;
          } else {
            document.getElementById("reqTable").innerHTML = '<p style="text-align:center; padding:20px; color:#888;">No requisitions found.</p>';
          }
        } catch (e) { console.error(e); }
      }

      function openReqModal() {
        itemList = []; 
        Swal.fire({
          title: "New Requisition",
          width: "600px",
          html: `
            <div style="text-align:left; margin-bottom:10px;">
                <label style="font-size:12px; font-weight:600; color:#666;">Purpose / Project Name</label>
                <input id="req-remarks" class="swal2-input" placeholder="e.g., Office Supplies Q1" style="margin: 5px 0 15px 0;">
                
                <h4 style="margin-top:20px; border-bottom:1px solid #eee; padding-bottom:5px;">Items</h4>
                <div id="item-container" style="max-height:150px; overflow-y:auto; margin-bottom:10px;"></div>
                
                <div style="display:flex; gap:10px; margin-top:10px;">
                    <input id="new-item" placeholder="Item Name" class="swal2-input" style="margin:0; flex:2;">
                    <input id="new-qty" type="number" placeholder="Qty" class="swal2-input" style="margin:0; flex:1;">
                    <input id="new-unit" placeholder="Unit" class="swal2-input" style="margin:0; flex:1;">
                    <button type="button" onclick="addItem()" class="action-btn" style="padding:0 15px; background:var(--brand-green); color:white;">+</button>
                </div>
            </div>
          `,
          confirmButtonText: "Submit Request",
          confirmButtonColor: "#2ca078",
          showCancelButton: true,
          preConfirm: () => {
            if (itemList.length === 0) return Swal.showValidationMessage("Please add at least one item");
            return { remarks: document.getElementById("req-remarks").value, items: itemList };
          },
        }).then(async (result) => {
          if (result.isConfirmed) {
            const res = await fetch("../api/requisition.php", {
              method: "POST",
              headers: { "Content-Type": "application/json" },
              body: JSON.stringify(result.value),
            });
            const data = await res.json();
            if (data.status === "success") {
              Swal.fire("Success", data.message, "success");
              loadReqs();
            } else {
              Swal.fire("Error", data.message, "error");
            }
          }
        });
      }

      window.addItem = function () {
        const name = document.getElementById("new-item").value;
        const qty = document.getElementById("new-qty").value;
        const unit = document.getElementById("new-unit").value;
        if (!name || !qty) return;
        itemList.push({ name, qty, unit });
        renderItems();
        document.getElementById("new-item").value = "";
        document.getElementById("new-qty").value = "";
        document.getElementById("new-item").focus();
      };

      function renderItems() {
        const container = document.getElementById("item-container");
        if (itemList.length === 0) {
          container.innerHTML = '<span style="color:#aaa; font-size:12px;">No items added yet.</span>';
          return;
        }
        container.innerHTML = itemList.map((item, index) => `
            <div class="item-row">
                <span style="font-weight:500;">${item.name}</span>
                <span>${item.qty}</span>
                <span style="color:#666; font-size:12px;">${item.unit}</span>
                <span class="remove-btn" onclick="itemList.splice(${index},1); renderItems()">×</span>
            </div>
        `).join("");
      }

      loadReqs();
    </script>
  </body>
</html>