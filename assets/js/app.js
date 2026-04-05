/* =============================================
   Base Hospital Nintavur - Staff Management System
   Main JavaScript Application
   ============================================= */

const API = {
  auth: 'api/auth.php',
  staff: 'api/staff.php',
  transfers: 'api/transfers.php',
  departments: 'api/departments.php',
  attendance: 'api/attendance.php'
};

// Check login status on startup
document.addEventListener('DOMContentLoaded', () => {
  const isLoggedIn = sessionStorage.getItem('isLoggedIn');
  if (isLoggedIn === 'true') {
    document.body.classList.add('logged-in');
    document.getElementById('loginOverlay').style.display = 'none';
    initApp();
  }
});

async function handleLogin(e) {
  e.preventDefault();
  const btn = document.getElementById('loginBtn');
  const user = document.getElementById('loginUsername').value;
  const pass = document.getElementById('loginPassword').value;

  btn.disabled = true;
  btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Authenticating...';

  const res = await api(API.auth, 'POST', { username: user, password: pass });

  if (res.success) {
    toast('Login Successful!', 'success');
    sessionStorage.setItem('isLoggedIn', 'true');
    sessionStorage.setItem('userName', res.user.name);
    sessionStorage.setItem('userRole', res.user.role);

    // Update UI
    document.body.classList.add('logged-in');
    document.getElementById('loginOverlay').style.animation = 'fadeOut 0.5s forwards';
    setTimeout(() => {
      document.getElementById('loginOverlay').style.display = 'none';
      initApp();
    }, 500);
  } else {
    toast(res.message, 'error');
    btn.disabled = false;
    btn.innerHTML = '<i class="fas fa-sign-in-alt"></i> Login';
  }
}

function handleLogout() {
  sessionStorage.clear();
  location.reload();
}

function initApp() {
  updateClock();
  setInterval(updateClock, 1000);
  loadDepartments();
  initCharts();
  refreshDashboard();
}

function initCharts() {
  // 1. Staff by Department
  const deptOptions = {
    series: [{ name: 'Staff', data: [] }],
    chart: { type: 'bar', height: 280, toolbar: { show: false } },
    colors: ['#2563eb', '#7c3aed', '#059669', '#d97706', '#dc2626'],
    plotOptions: { bar: { borderRadius: 6, distributed: true } },
    xaxis: { categories: [] },
    legend: { show: false }
  };
  state.deptChart = new ApexCharts(document.querySelector("#deptChart"), deptOptions);
  state.deptChart.render();

  // 2. Staff Status
  const statusOptions = {
    series: [],
    chart: { type: 'donut', height: 280 },
    labels: [],
    colors: ['#10b981', '#94a3b8', '#2563eb', '#ef4444', '#8b5cf6'],
    plotOptions: { pie: { donut: { size: '70%', labels: { show: true, total: { show: true } } } } }
  };
  state.statusChart = new ApexCharts(document.querySelector("#statusChart"), statusOptions);
  state.statusChart.render();

  // 3. Growth
  const growthOptions = {
    series: [{ name: 'Staff Growth', data: [12, 18, 15, 25, 22, 30, 35] }],
    chart: { type: 'area', height: 200, toolbar: { show: false } },
    stroke: { curve: 'smooth', width: 2 },
    fill: { type: 'gradient', gradient: { shadeIntensity: 1, opacityFrom: 0.4, opacityTo: 0.1 } },
    xaxis: { categories: ['Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'] },
    colors: ['#2563eb']
  };
  state.growthChart = new ApexCharts(document.querySelector("#growthChart"), growthOptions);
  state.growthChart.render();
}

// ===== APP STATE =====
let state = {
  departments: [],
  staffPage: 1,
  transferPage: 1,
  staffSearch: '',
  transferSearch: '',
  searchTimer: null,
  deleteCallback: null,
  currentStaffId: null,
  deptChart: null,
  statusChart: null,
  growthChart: null
};

// ===== AVATAR COLORS =====
const avatarColors = [
  '#2563eb', '#7c3aed', '#db2777', '#dc2626',
  '#059669', '#d97706', '#0891b2', '#4f46e5'
];

function getAvatarColor(name = '') {
  let hash = 0;
  for (let c of name) hash = c.charCodeAt(0) + ((hash << 5) - hash);
  return avatarColors[Math.abs(hash) % avatarColors.length];
}

function getInitials(name = '') {
  return name.split(' ').slice(0, 2).map(n => n[0]).join('').toUpperCase();
}

// ===== API HELPER =====
async function api(url, method = 'GET', data = null) {
  const opts = { method, headers: { 'Content-Type': 'application/json' } };
  if (data && method !== 'GET') opts.body = JSON.stringify(data);
  try {
    const res = await fetch(url, opts);
    const text = await res.text();
    try {
      return JSON.parse(text);
    } catch (e) {
      console.error('Server returned non-JSON:', text);
      return { success: false, message: 'Server error: ' + (text.substring(0, 50) || 'Invalid response') };
    }
  } catch (e) {
    console.error('Fetch error:', e);
    return { success: false, message: 'Network error. Make sure XAMPP is running.' };
  }
}

// ===== TOAST NOTIFICATIONS =====
function toast(message, type = 'info', duration = 4000) {
  const icons = { success: 'check-circle', error: 'times-circle', warning: 'exclamation-triangle', info: 'info-circle' };
  const container = document.getElementById('toastContainer');
  const el = document.createElement('div');
  el.className = `toast toast-${type}`;
  el.innerHTML = `
    <i class="fas fa-${icons[type]}"></i>
    <span>${message}</span>
    <span class="toast-close" onclick="this.parentElement.remove()"><i class="fas fa-times"></i></span>
  `;
  container.appendChild(el);
  setTimeout(() => {
    el.classList.add('removing');
    setTimeout(() => el.remove(), 300);
  }, duration);
}

// ===== MODAL HELPERS =====
function openModal(id) { document.getElementById(id).classList.add('show'); }
function closeModal(id) { document.getElementById(id).classList.remove('show'); }

// ===== PAGE NAVIGATION =====
function showPage(pageId) {
  document.querySelectorAll('.page').forEach(p => p.classList.remove('active'));
  document.querySelectorAll('.nav-item').forEach(n => n.classList.remove('active'));

  const page = document.getElementById('page-' + pageId);
  if (page) page.classList.add('active');

  // Activate nav item
  document.querySelectorAll('.nav-item').forEach(item => {
    if (item.getAttribute('onclick') && item.getAttribute('onclick').includes(`'${pageId}'`)) {
      item.classList.add('active');
    }
  });

  // Update breadcrumb
  const titles = {
    'dashboard': 'Dashboard', 'staff-list': 'Staff Directory', 'add-staff': 'Add Staff',
    'view-staff': 'Staff Profile', 'transfer-list': 'Transfers', 'add-transfer': 'New Transfer',
    'attendance': 'Attendance', 'departments': 'Departments', 'reports': 'Reports'
  };
  const icons = {
    'dashboard': 'th-large', 'staff-list': 'users', 'add-staff': 'user-plus',
    'view-staff': 'id-card', 'transfer-list': 'exchange-alt', 'add-transfer': 'file-medical-alt',
    'attendance': 'calendar-check', 'departments': 'building', 'reports': 'chart-bar'
  };
  const bc = document.getElementById('breadcrumb');
  bc.innerHTML = `<i class="fas fa-${icons[pageId] || 'circle'}"></i><span>${titles[pageId] || pageId}</span>`;

  // Close mobile sidebar
  document.getElementById('sidebar').classList.remove('mobile-open');

  // Lazy load page data
  if (pageId === 'dashboard') refreshDashboard();
  else if (pageId === 'staff-list') { loadDepartments(); loadStaff(); }
  else if (pageId === 'add-staff') loadDepartmentsSelect();
  else if (pageId === 'transfer-list') loadTransfers();
  else if (pageId === 'add-transfer') loadTransferDepts();
  else if (pageId === 'attendance') initAttendance();
  else if (pageId === 'departments') loadDepartmentsPage();
}

// ===== CLOCK & DATE =====
function updateClock() {
  const now = new Date();
  const timeStr = now.toLocaleTimeString('en-IN', { hour: '2-digit', minute: '2-digit', second: '2-digit' });
  const dateStr = now.toLocaleDateString('en-IN', { weekday: 'long', day: 'numeric', month: 'short', year: 'numeric' });

  const sidebarTime = document.getElementById('sidebarTime');
  const headerDate = document.getElementById('headerDate');
  if (sidebarTime) sidebarTime.textContent = timeStr;
  if (headerDate) headerDate.textContent = dateStr;

  // Greeting
  const hour = now.getHours();
  const greetings = { morning: '☀️ Good Morning!', afternoon: '🌤️ Good Afternoon!', evening: '🌇 Good Evening!' };
  let greet = hour < 12 ? greetings.morning : hour < 17 ? greetings.afternoon : greetings.evening;
  const el = document.getElementById('dashboardGreeting');
  if (el) el.textContent = `${greet} Here's today's summary.`;
}

// ===== DASHBOARD =====
async function refreshDashboard() {
  const data = await api(`${API.staff}?action=stats`);
  if (!data.success) return toast('Failed to load dashboard', 'error');

  const d = data.data;
  animateNumber('stat-total', d.total_staff);
  animateNumber('stat-new', d.new_this_month);
  animateNumber('stat-transfers', d.pending_transfers);
  animateNumber('stat-depts', d.total_departments);

  if (state.deptChart) {
    state.deptChart.updateOptions({
      series: [{ data: d.dept_stats.map(x => x.count) }],
      xaxis: { categories: d.dept_stats.map(x => x.name) }
    });
  }
  if (state.statusChart) {
    state.statusChart.updateOptions({
      series: d.status_stats.map(x => parseInt(x.cnt)),
      labels: d.status_stats.map(x => x.status)
    });
  }
  renderRecentStaff(d.recent_staff);
}

function animateNumber(id, target) {
  const el = document.getElementById(id);
  if (!el) return;
  let start = 0;
  const duration = 1000;
  const startTime = performance.now();
  function step(now) {
    const elapsed = now - startTime;
    const progress = Math.min(elapsed / duration, 1);
    el.textContent = Math.floor(progress * target);
    if (progress < 1) requestAnimationFrame(step);
    else el.textContent = target;
  }
  requestAnimationFrame(step);
}

const BAR_COLORS = ['#2563eb', '#8b5cf6', '#10b981', '#f59e0b', '#ef4444'];

function renderDeptChart(depts = []) {
  const el = document.getElementById('deptChart');
  if (!el || !depts.length) return;
  const max = Math.max(...depts.map(d => parseInt(d.count))) || 1;
  el.innerHTML = depts.map((d, i) => `
    <div class="dept-bar-item">
      <span class="dept-bar-label" title="${d.name}">${d.name}</span>
      <div class="dept-bar-track">
        <div class="dept-bar-fill" style="width:0;background:${BAR_COLORS[i % BAR_COLORS.length]}" data-w="${Math.round((d.count / max) * 100)}"></div>
      </div>
      <span class="dept-bar-count">${d.count}</span>
    </div>
  `).join('');
  setTimeout(() => {
    el.querySelectorAll('.dept-bar-fill').forEach(b => {
      b.style.width = b.dataset.w + '%';
    });
  }, 100);
}

function renderRecentStaff(staffList = []) {
  const el = document.getElementById('recentStaffList');
  if (!el) return;
  if (!staffList.length) { el.innerHTML = '<p style="text-align:center;color:var(--text-muted);font-size:.85rem;padding:1rem">No recent staff</p>'; return; }
  el.innerHTML = staffList.map(s => `
    <div class="recent-item" onclick="viewStaff_byName('${s.staff_id}')">
      <div class="ri-avatar" style="background:${getAvatarColor(s.full_name)}">${getInitials(s.full_name)}</div>
      <div class="ri-info">
        <span class="ri-name">${s.full_name}</span>
        <span class="ri-role">${s.designation} · ${s.dept || '-'}</span>
      </div>
      <small style="color:var(--text-muted);font-size:.7rem">${formatDate(s.joining_date)}</small>
    </div>
  `).join('');
}

const STATUS_COLORS = {
  'Active': '#10b981', 'Inactive': '#94a3b8', 'Transferred': '#2563eb',
  'Resigned': '#ef4444', 'Retired': '#8b5cf6'
};

function renderStatusChart(stats = []) {
  const el = document.getElementById('statusChart');
  if (!el) return;
  el.innerHTML = stats.map(s => `
    <div class="status-item">
      <div class="status-dot" style="background:${STATUS_COLORS[s.status] || '#94a3b8'}"></div>
      <span class="status-lbl">${s.status}</span>
      <span class="status-cnt">${s.cnt}</span>
    </div>
  `).join('');
}

// ===== STAFF - LOAD LIST =====
async function loadStaff() {
  const search = document.getElementById('staffSearch')?.value || '';
  const dept = document.getElementById('filterDept')?.value || '';
  const status = document.getElementById('filterStatus')?.value || '';
  const page = state.staffPage;

  const url = `${API.staff}?action=list&page=${page}&limit=10&search=${encodeURIComponent(search)}&department=${dept}&status=${status}`;
  const data = await api(url);

  const tbody = document.getElementById('staffTableBody');
  if (!data.success) {
    tbody.innerHTML = `<tr><td colspan="7" class="loading-row" style="color:var(--danger)"><i class="fas fa-exclamation-circle"></i> ${data.message}</td></tr>`;
    return;
  }

  if (!data.data.length) {
    tbody.innerHTML = `<tr><td colspan="7" class="loading-row"><i class="fas fa-user-slash"></i> No staff records found</td></tr>`;
    document.getElementById('staffTableInfo').textContent = 'No records found';
    document.getElementById('staffPagination').innerHTML = '';
    return;
  }

  tbody.innerHTML = data.data.map(s => `
    <tr>
      <td><span style="font-family:monospace;font-weight:700;color:var(--primary);font-size:.85rem">${s.staff_id}</span></td>
      <td>
        <div class="staff-cell">
          <div class="staff-avatar" style="background:${getAvatarColor(s.full_name)}">${getInitials(s.full_name)}</div>
          <div class="staff-name-info">
            <span class="sn">${s.full_name}</span>
            <span class="sd">${s.designation} · ${s.gender}</span>
          </div>
        </div>
      </td>
      <td>${s.department_name || '<span style="color:var(--text-muted)">—</span>'}</td>
      <td>${s.phone}</td>
      <td>${formatDate(s.joining_date)}</td>
      <td>${statusBadge(s.status)}</td>
      <td>
        <div style="display:flex;gap:.4rem">
          <button class="btn-icon view" onclick="viewStaff(${s.id})" title="View"><i class="fas fa-eye"></i></button>
          <button class="btn-icon edit" onclick="editStaff(${s.id})" title="Edit"><i class="fas fa-edit"></i></button>
          <button class="btn-icon transfer" onclick="quickTransfer(${s.id},'${s.full_name}')" title="Transfer"><i class="fas fa-exchange-alt"></i></button>
          <button class="btn-icon delete" onclick="confirmDelete('staff',${s.id},'${escapeQ(s.full_name)}')" title="Delete"><i class="fas fa-trash"></i></button>
        </div>
      </td>
    </tr>
  `).join('');

  document.getElementById('staffTableInfo').textContent = `Showing ${data.data.length} of ${data.total} records`;
  renderPagination('staffPagination', data.page, data.pages, pg => { state.staffPage = pg; loadStaff(); });
}

function debounceSearch() {
  clearTimeout(state.searchTimer);
  state.searchTimer = setTimeout(() => { state.staffPage = 1; loadStaff(); }, 400);
}

function clearFilters() {
  document.getElementById('staffSearch').value = '';
  document.getElementById('filterDept').value = '';
  document.getElementById('filterStatus').value = '';
  state.staffPage = 1;
  loadStaff();
}

function exportStaff() {
  const search = document.getElementById('staffSearch')?.value || '';
  const dept = document.getElementById('filterDept')?.value || '';
  const status = document.getElementById('filterStatus')?.value || '';
  const url = `${API.staff}?action=list&limit=9999&format=csv&search=${encodeURIComponent(search)}&department=${dept}&status=${status}`;

  window.open(url, '_blank');
  toast('Staff report downloaded!', 'success');
}

// ===== VIEW STAFF PROFILE =====
async function viewStaff(id) {
  const data = await api(`${API.staff}?action=get&id=${id}`);
  if (!data.success) return toast('Failed to load staff details', 'error');
  const s = data.data;
  const color = getAvatarColor(s.full_name);

  document.getElementById('staffProfileContent').innerHTML = `
    <div class="profile-header card" style="border:none">
      <div class="profile-avatar" style="background:${color}">${getInitials(s.full_name)}</div>
      <div class="profile-basic">
        <div class="profile-name">${s.full_name}</div>
        <div class="profile-role">${s.designation}</div>
        <div class="profile-id">ID: ${s.staff_id}</div>
        <div class="profile-meta">
          ${statusBadge(s.status)}
          <span class="profile-tag">${s.employment_type}</span>
          ${s.blood_group ? `<span class="profile-tag">🩸 ${s.blood_group}</span>` : ''}
        </div>
      </div>
    </div>
    <div class="profile-body">
      <div class="profile-section card">
        <h4><i class="fas fa-user"></i> Personal Information</h4>
        ${pf('Full Name', s.full_name)}
        ${pf('Gender', s.gender)}
        ${pf('Date of Birth', formatDate(s.date_of_birth))}
        ${pf('Blood Group', s.blood_group || '—')}
        ${pf('Phone', s.phone)}
        ${pf('Email', s.email || '—')}
        ${pf('Address', s.address)}
      </div>
      <div class="profile-section card">
        <h4><i class="fas fa-briefcase"></i> Professional Information</h4>
        ${pf('Department', s.department_name || '—')}
        ${pf('Designation', s.designation)}
        ${pf('Qualification', s.qualification || '—')}
        ${pf('Joining Date', formatDate(s.joining_date))}
        ${pf('Employment Type', s.employment_type)}
        ${pf('Salary', s.salary ? '₹' + Number(s.salary).toLocaleString('en-IN') : '—')}
      </div>
      <div class="profile-section card">
        <h4><i class="fas fa-phone-alt"></i> Emergency Contact</h4>
        ${pf('Contact Name', s.emergency_contact_name || '—')}
        ${pf('Contact Phone', s.emergency_contact_phone || '—')}
      </div>
      <div class="profile-section card">
        <h4><i class="fas fa-clock"></i> System Info</h4>
        ${pf('Staff ID', s.staff_id)}
        ${pf('Status', s.status)}
        ${pf('Added On', formatDateTime(s.created_at))}
        ${pf('Last Updated', formatDateTime(s.updated_at))}
      </div>
    </div>
  `;

  document.getElementById('editStaffBtn').setAttribute('onclick', `editStaff(${s.id})`);
  showPage('view-staff');
}

function pf(label, value) {
  return `<div class="profile-field"><span class="pf-label">${label}</span><span class="pf-value">${value}</span></div>`;
}

// ===== ADD / EDIT STAFF =====
async function loadDepartmentsSelect() {
  if (!state.departments.length) await loadDepartments();
  const selects = ['sf_dept', 'filterDept', 'tf_toDept'];
  selects.forEach(id => {
    const el = document.getElementById(id);
    if (!el) return;
    const current = el.value;
    const first = el.options[0];
    el.innerHTML = '';
    el.appendChild(first);
    state.departments.forEach(d => {
      const opt = document.createElement('option');
      opt.value = d.id;
      opt.textContent = d.name;
      el.appendChild(opt);
    });
    if (current) el.value = current;
  });
}

async function loadDepartments() {
  const data = await api(`${API.departments}?action=list`);
  if (data.success) {
    state.departments = data.data;
    loadDepartmentsSelect();
  }
}

function resetStaffForm() {
  document.getElementById('staffForm').reset();
  document.getElementById('staffEditId').value = '';
  document.getElementById('staffFormTitle').textContent = 'Add New Staff';
  document.getElementById('staffSubmitBtn').innerHTML = '<i class="fas fa-save"></i> Save Staff';
}

async function editStaff(id) {
  const data = await api(`${API.staff}?action=get&id=${id}`);
  if (!data.success) return toast('Failed to load staff data', 'error');
  const s = data.data;

  await loadDepartmentsSelect();

  document.getElementById('staffEditId').value = s.id;
  document.getElementById('sf_name').value = s.full_name;
  document.getElementById('sf_gender').value = s.gender;
  document.getElementById('sf_dob').value = s.date_of_birth;
  document.getElementById('sf_phone').value = s.phone;
  document.getElementById('sf_email').value = s.email || '';
  document.getElementById('sf_blood').value = s.blood_group || '';
  document.getElementById('sf_address').value = s.address;
  document.getElementById('sf_dept').value = s.department_id || '';
  document.getElementById('sf_desig').value = s.designation;
  document.getElementById('sf_qual').value = s.qualification || '';
  document.getElementById('sf_joining').value = s.joining_date;
  document.getElementById('sf_emptype').value = s.employment_type;
  document.getElementById('sf_salary').value = s.salary || '';
  document.getElementById('sf_status').value = s.status;
  document.getElementById('sf_emname').value = s.emergency_contact_name || '';
  document.getElementById('sf_emphone').value = s.emergency_contact_phone || '';

  document.getElementById('staffFormTitle').textContent = `Edit Staff — ${s.full_name}`;
  document.getElementById('staffSubmitBtn').innerHTML = '<i class="fas fa-save"></i> Update Staff';
  showPage('add-staff');
}

async function submitStaffForm(e) {
  e.preventDefault();
  const editId = document.getElementById('staffEditId').value;
  const form = document.getElementById('staffForm');
  const formData = new FormData(form);
  const data = Object.fromEntries(formData.entries());

  const btn = document.getElementById('staffSubmitBtn');
  btn.disabled = true;
  btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Saving...';

  let result;
  if (editId) {
    result = await api(`${API.staff}?id=${editId}`, 'PUT', data);
  } else {
    result = await api(API.staff, 'POST', data);
  }

  btn.disabled = false;
  btn.innerHTML = editId ? '<i class="fas fa-save"></i> Update Staff' : '<i class="fas fa-save"></i> Save Staff';

  if (result.success) {
    toast(result.message, 'success');
    if (!editId) {
      toast(`Staff ID: ${result.staff_id}`, 'info', 6000);
      resetStaffForm();
    }
    setTimeout(() => showPage('staff-list'), 1000);
  } else {
    toast(result.message || 'Failed to save staff', 'error');
  }
}

// ===== QUICK TRANSFER =====
function quickTransfer(staffId, staffName) {
  showPage('add-transfer');
  setTimeout(async () => {
    const data = await api(`${API.staff}?action=get&id=${staffId}`);
    if (data.success) prefillTransferStaff(data.data);
  }, 300);
}

// ===== TRANSFERS =====
async function loadTransfers() {
  const search = document.getElementById('transferSearch')?.value || '';
  const status = document.getElementById('filterTransferStatus')?.value || '';
  const url = `${API.transfers}?action=list&page=${state.transferPage}&limit=10&search=${encodeURIComponent(search)}&status=${status}`;
  const data = await api(url);

  const tbody = document.getElementById('transferTableBody');
  if (!data.success) {
    tbody.innerHTML = `<tr><td colspan="7" class="loading-row" style="color:var(--danger)">${data.message}</td></tr>`;
    return;
  }

  if (!data.data.length) {
    tbody.innerHTML = `<tr><td colspan="7" class="loading-row"><i class="fas fa-inbox"></i> No transfer records</td></tr>`;
    document.getElementById('transferTableInfo').textContent = 'No records';
    document.getElementById('transferPagination').innerHTML = '';
    return;
  }

  tbody.innerHTML = data.data.map(t => `
    <tr>
      <td><span style="font-family:monospace;font-weight:700;font-size:.82rem;color:var(--primary)">${t.transfer_no}</span></td>
      <td>
        <div class="staff-cell">
          <div class="staff-avatar" style="background:${getAvatarColor(t.full_name)}">${getInitials(t.full_name)}</div>
          <div class="staff-name-info">
            <span class="sn">${t.full_name}</span>
            <span class="sd">${t.sid}</span>
          </div>
        </div>
      </td>
      <td>${t.from_dept_name || '—'}</td>
      <td>${t.to_dept_name || '—'}</td>
      <td>${formatDate(t.transfer_date)}</td>
      <td>${transferStatusBadge(t.status)}</td>
      <td>
        <div style="display:flex;gap:.4rem">
          <button class="btn-icon edit" onclick="openTransferStatusModal(${t.id},'${t.status}','${escapeQ(t.approved_by || '')}','${escapeQ(t.remarks || '')}','${escapeQ(t.to_designation || '')}')" title="Update Status"><i class="fas fa-tasks"></i></button>
          <button class="btn-icon delete" onclick="confirmDelete('transfer',${t.id},'Transfer ${t.transfer_no}')" title="Delete"><i class="fas fa-trash"></i></button>
        </div>
      </td>
    </tr>
  `).join('');

  document.getElementById('transferTableInfo').textContent = `Showing ${data.data.length} of ${data.total} records`;
  renderPagination('transferPagination', data.page, data.pages, pg => { state.transferPage = pg; loadTransfers(); });
}

function debounceTransferSearch() {
  clearTimeout(state.searchTimer);
  state.searchTimer = setTimeout(() => { state.transferPage = 1; loadTransfers(); }, 400);
}

async function loadTransferDepts() {
  if (!state.departments.length) await loadDepartments();
  const el = document.getElementById('tf_toDept');
  if (!el) return;
  el.innerHTML = '<option value="">Select Target Department</option>';
  state.departments.forEach(d => {
    el.innerHTML += `<option value="${d.id}">${d.name}</option>`;
  });
  // Set default transfer date
  const dateEl = document.getElementById('tf_date');
  if (dateEl && !dateEl.value) dateEl.value = new Date().toISOString().split('T')[0];
}

// Staff search for transfer form
let staffSearchTimer = null;
async function searchStaffForTransfer() {
  const query = document.getElementById('tf_staffSearch').value;
  const dropdown = document.getElementById('staffDropdown');
  clearTimeout(staffSearchTimer);

  if (query.length < 2) { dropdown.classList.remove('show'); return; }

  staffSearchTimer = setTimeout(async () => {
    const data = await api(`${API.staff}?action=list&search=${encodeURIComponent(query)}&limit=8`);
    if (!data.success || !data.data.length) {
      dropdown.innerHTML = '<div class="dropdown-item" style="color:var(--text-muted)">No staff found</div>';
      dropdown.classList.add('show');
      return;
    }
    dropdown.innerHTML = data.data.map(s => `
      <div class="dropdown-item" onclick="selectStaffForTransfer(${JSON.stringify(s).replace(/"/g, '&quot;')})">
        <div class="di-avatar" style="background:${getAvatarColor(s.full_name)}">${getInitials(s.full_name)}</div>
        <div>
          <span class="di-name">${s.full_name}</span>
          <span class="di-dept">${s.staff_id} · ${s.department_name || 'No Dept'} · ${s.designation}</span>
        </div>
      </div>
    `).join('');
    dropdown.classList.add('show');
  }, 300);
}

function selectStaffForTransfer(staff) {
  document.getElementById('tf_staffId').value = staff.id;
  document.getElementById('tf_staffSearch').value = staff.full_name;
  document.getElementById('staffDropdown').classList.remove('show');
  prefillTransferStaff(staff);
}

function prefillTransferStaff(s) {
  document.getElementById('tf_staffId').value = s.id;
  document.getElementById('tf_staffSearch').value = s.full_name;
  document.getElementById('tf_toDesig').value = s.designation || '';
  document.getElementById('selectedStaffInfo').style.display = 'block';
  document.getElementById('sicAvatar').style.background = getAvatarColor(s.full_name);
  document.getElementById('sicAvatar').textContent = getInitials(s.full_name);
  document.getElementById('sicName').textContent = s.full_name;
  document.getElementById('sicDept').textContent = s.department_name || `Dept ID: ${s.department_id}`;
  document.getElementById('sicDesig').textContent = s.designation;
  document.getElementById('staffDropdown').classList.remove('show');
}

async function submitTransferForm(e) {
  e.preventDefault();
  const staffId = document.getElementById('tf_staffId').value;
  if (!staffId) return toast('Please select a staff member', 'warning');

  const data = {
    staff_id: staffId,
    to_department_id: document.getElementById('tf_toDept').value,
    to_designation: document.getElementById('tf_toDesig').value,
    transfer_date: document.getElementById('tf_date').value,
    status: document.getElementById('tf_status').value,
    approved_by: document.getElementById('tf_approvedBy').value,
    reason: document.getElementById('tf_reason').value,
    remarks: document.getElementById('tf_remarks').value
  };

  const result = await api(API.transfers, 'POST', data);
  if (result.success) {
    toast(result.message, 'success');
    toast(`Transfer No: ${result.transfer_no}`, 'info', 6000);
    resetTransferForm();
    setTimeout(() => showPage('transfer-list'), 1200);
  } else {
    toast(result.message || 'Failed to create transfer', 'error');
  }
}

function resetTransferForm() {
  document.getElementById('transferForm').reset();
  document.getElementById('tf_staffId').value = '';
  document.getElementById('selectedStaffInfo').style.display = 'none';
  document.getElementById('staffDropdown').classList.remove('show');
  document.getElementById('transferFormTitle').textContent = 'New Staff Transfer';
  loadTransferDepts();
}

// Transfer Status Modal
function openTransferStatusModal(id, status, approvedBy, remarks, toDesig) {
  document.getElementById('tsm_id').value = id;
  document.getElementById('tsm_status').value = status;
  document.getElementById('tsm_approved_by').value = approvedBy;
  document.getElementById('tsm_remarks').value = remarks;
  openModal('transferStatusModal');
}

async function updateTransferStatus() {
  const id = document.getElementById('tsm_id').value;
  const data = {
    status: document.getElementById('tsm_status').value,
    approved_by: document.getElementById('tsm_approved_by').value,
    remarks: document.getElementById('tsm_remarks').value,
    to_designation: ''
  };
  const result = await api(`${API.transfers}?id=${id}`, 'PUT', data);
  if (result.success) {
    toast(result.message, 'success');
    closeModal('transferStatusModal');
    loadTransfers();
  } else {
    toast(result.message, 'error');
  }
}

// ===== DELETE CONFIRMATION =====
function confirmDelete(type, id, name) {
  document.getElementById('deleteModalMsg').textContent = `Are you sure you want to delete "${name}"? This action cannot be undone.`;
  document.getElementById('confirmDeleteBtn').onclick = () => performDelete(type, id);
  openModal('deleteModal');
}

async function performDelete(type, id) {
  let url = type === 'staff' ? `${API.staff}?id=${id}` : `${API.transfers}?id=${id}`;
  const result = await api(url, 'DELETE');
  closeModal('deleteModal');
  if (result.success) {
    toast(result.message, 'success');
    if (type === 'staff') loadStaff();
    else loadTransfers();
  } else {
    toast(result.message, 'error');
  }
}

// ===== ATTENDANCE =====
function initAttendance() {
  const now = new Date();
  const todayStr = now.toISOString().split('T')[0];

  // Set today's date in mark tab
  const markDate = document.getElementById('attMarkDate');
  if (markDate) markDate.value = todayStr;

  // Set month/year dropdowns in monthly view
  const monthEl = document.getElementById('attMonth');
  const yearEl = document.getElementById('attYear');
  if (monthEl) monthEl.value = now.getMonth() + 1;
  if (yearEl) {
    yearEl.innerHTML = '';
    for (let y = now.getFullYear(); y >= 2020; y--) {
      yearEl.innerHTML += `<option value="${y}" ${y === now.getFullYear() ? 'selected' : ''}>${y}</option>`;
    }
  }

  // Populate department filter in mark tab
  const deptSel = document.getElementById('attMarkDept');
  if (deptSel && state.departments.length) {
    deptSel.innerHTML = '<option value="">All Departments</option>';
    state.departments.forEach(d => {
      deptSel.innerHTML += `<option value="${d.id}">${d.name}</option>`;
    });
  } else {
    loadDepartments().then(() => {
      const ds = document.getElementById('attMarkDept');
      if (ds) {
        ds.innerHTML = '<option value="">All Departments</option>';
        state.departments.forEach(d => {
          ds.innerHTML += `<option value="${d.id}">${d.name}</option>`;
        });
      }
    });
  }

  loadAttendanceSummary();
  loadTodaySheet();
}

function switchAttTab(tab) {
  document.getElementById('tab-mark').classList.toggle('active', tab === 'mark');
  document.getElementById('tab-view').classList.toggle('active', tab === 'view');
  document.getElementById('att-panel-mark').style.display = tab === 'mark' ? '' : 'none';
  document.getElementById('att-panel-view').style.display = tab === 'view' ? '' : 'none';
  if (tab === 'view') loadAttendanceHistory();
}

async function loadAttendanceSummary() {
  const now = new Date();
  const data = await api(`${API.attendance}?action=summary&month=${now.getMonth() + 1}&year=${now.getFullYear()}`);
  if (!data.success) return;
  const d = data.data;
  document.getElementById('att-today-present').textContent = d.today_present;
  document.getElementById('att-today-absent').textContent = d.today_absent;
  document.getElementById('att-month-present').textContent = d.present;
  document.getElementById('att-month-leave').textContent = d.leave + d.halfday;
  document.getElementById('att-total-staff').textContent = d.total_staff;
}

async function loadTodaySheet() {
  const date = document.getElementById('attMarkDate')?.value || new Date().toISOString().split('T')[0];
  const dept = document.getElementById('attMarkDept')?.value || '';
  const tbody = document.getElementById('attMarkBody');
  const info = document.getElementById('attMarkInfo');

  tbody.innerHTML = `<tr><td colspan="8" class="loading-row"><i class="fas fa-spinner fa-spin"></i> Loading staff...</td></tr>`;

  const data = await api(`${API.attendance}?action=today_sheet&date=${date}&dept=${dept}`);
  if (!data || !data.success) {
    tbody.innerHTML = `<tr><td colspan="8" class="loading-row" style="color:var(--danger)">Failed to load attendance sheet</td></tr>`;
    return;
  }

  const rows = data.data;
  if (!rows.length) {
    tbody.innerHTML = `<tr><td colspan="8" class="loading-row"><i class="fas fa-user-slash"></i> No active staff found</td></tr>`;
    info.textContent = 'No records';
    return;
  }

  const statusOpts = ['Present', 'Absent', 'Half-Day', 'Leave', 'Holiday'];
  tbody.innerHTML = rows.map((r, i) => {
    const status = r.status || 'Present';
    const cin = r.check_in || '';
    const cout = r.check_out || '';
    const remarks = r.remarks || '';
    const sClass = 's-' + status.toLowerCase().replace('-', '').replace(' ', '');
    const rowCls = status === 'Present' ? 'att-row-marked' : (status === 'Absent' ? 'att-row-absent' : '');
    return `
    <tr class="${rowCls}" id="att-row-${r.staff_db_id}">
      <td style="color:var(--text-muted);font-size:.75rem">${i + 1}</td>
      <td><span style="font-family:monospace;font-weight:700;font-size:.82rem;color:var(--primary)">${r.sid}</span></td>
      <td>
        <div class="staff-cell">
          <div class="staff-avatar" style="background:${getAvatarColor(r.full_name)}">${getInitials(r.full_name)}</div>
          <div class="staff-name-info">
            <span class="sn">${r.full_name}</span>
            <span class="sd">${r.designation}</span>
          </div>
        </div>
      </td>
      <td style="font-size:.78rem">${r.dept_name || '—'}</td>
      <td><input type="time" class="att-time-inp" id="cin-${r.staff_db_id}" value="${cin}" placeholder="09:00"></td>
      <td><input type="time" class="att-time-inp" id="cout-${r.staff_db_id}" value="${cout}" placeholder="17:00"></td>
      <td>
        <select class="att-status-sel ${sClass}" id="stat-${r.staff_db_id}"
          onchange="updateAttRowStyle(this, ${r.staff_db_id})">
          ${statusOpts.map(s => `<option value="${s}" ${s === status ? 'selected' : ''}>${s}</option>`).join('')}
        </select>
      </td>
      <td><input type="text" class="att-remarks-inp" id="rem-${r.staff_db_id}" value="${remarks}" placeholder="Optional..."></td>
    </tr>`;
  }).join('');

  info.textContent = `${rows.length} staff loaded — select status for each`;
}

function updateAttRowStyle(sel, staffDbId) {
  const status = sel.value;
  const sClass = 's-' + status.toLowerCase().replace('-', '').replace(' ', '');
  sel.className = `att-status-sel ${sClass}`;
  const row = document.getElementById(`att-row-${staffDbId}`);
  if (row) {
    row.className = status === 'Present' ? 'att-row-marked' : (status === 'Absent' ? 'att-row-absent' : '');
  }
}

async function saveAllAttendance() {
  const date = document.getElementById('attMarkDate')?.value;
  const rows = document.querySelectorAll('#attMarkBody tr[id^="att-row-"]');

  if (!rows.length) { toast('No attendance rows to save', 'warning'); return; }

  const records = [];
  rows.forEach(row => {
    const id = row.id.replace('att-row-', '');
    records.push({
      staff_id: id,
      date: date,
      check_in: document.getElementById(`cin-${id}`)?.value || null,
      check_out: document.getElementById(`cout-${id}`)?.value || null,
      status: document.getElementById(`stat-${id}`)?.value || 'Present',
      remarks: document.getElementById(`rem-${id}`)?.value || ''
    });
  });

  // Save each record
  let saved = 0, failed = 0;
  for (const rec of records) {
    const res = await api(API.attendance, 'POST', rec);
    if (res.success) saved++; else failed++;
  }

  if (saved > 0) {
    toast(`✅ ${saved} attendance records saved!`, 'success');
    loadAttendanceSummary();
  }
  if (failed > 0) toast(`${failed} records failed to save`, 'error');
}

async function loadAttendanceHistory() {
  const month = document.getElementById('attMonth')?.value || new Date().getMonth() + 1;
  const year = document.getElementById('attYear')?.value || new Date().getFullYear();
  const tbody = document.getElementById('attendanceTableBody');

  tbody.innerHTML = `<tr><td colspan="8" class="loading-row"><i class="fas fa-spinner fa-spin"></i> Loading...</td></tr>`;

  const data = await api(`${API.attendance}?action=list&month=${month}&year=${year}`);
  if (!data.success || !data.data.length) {
    tbody.innerHTML = `<tr><td colspan="8" class="loading-row"><i class="fas fa-calendar-times"></i> No attendance records for this period</td></tr>`;
    return;
  }

  tbody.innerHTML = data.data.map(a => {
    const sClass = 's-' + (a.status || 'present').toLowerCase().replace('-', '').replace(' ', '');
    return `
    <tr>
      <td style="font-family:monospace;font-weight:700;font-size:.82rem;color:var(--primary)">${a.sid}</td>
      <td>${a.full_name}</td>
      <td style="font-size:.78rem">${a.dept_name || '—'}</td>
      <td>${formatDate(a.date)}</td>
      <td>${a.check_in || '<span style="color:var(--text-muted)">—</span>'}</td>
      <td>${a.check_out || '<span style="color:var(--text-muted)">—</span>'}</td>
      <td><span class="badge badge-${a.status?.toLowerCase()}">${a.status}</span></td>
      <td style="font-size:.75rem;color:var(--text-muted)">${a.remarks || '—'}</td>
    </tr>`;
  }).join('');
}

// ===== DEPARTMENTS PAGE =====
const deptColors = ['#2563eb', '#7c3aed', '#db2777', '#059669', '#d97706', '#0891b2', '#ef4444', '#4f46e5', '#10b981', '#f59e0b', '#6366f1', '#14b8a6', '#ec4899', '#8b5cf6', '#06b6d4'];

async function loadDepartmentsPage() {
  if (!state.departments.length) await loadDepartments();
  const count_data = await api(`${API.staff}?action=stats`);
  const deptCounts = {};
  if (count_data.success) {
    count_data.data.dept_stats.forEach(d => deptCounts[d.name] = d.count);
  }

  const grid = document.getElementById('deptGrid');
  grid.innerHTML = state.departments.map((d, i) => `
    <div class="dept-card" onclick="">
      <div class="dept-card-icon" style="background:${deptColors[i % deptColors.length]};box-shadow:0 8px 24px ${deptColors[i % deptColors.length]}40">
        <i class="fas fa-${getDeptIcon(d.name)}"></i>
      </div>
      <div class="dept-card-name">${d.name}</div>
      <div class="dept-card-count">${deptCounts[d.name] || 0} Staff</div>
      <div class="dept-card-actions">
        <button class="btn-icon edit" onclick="editDepartment(${d.id},'${escapeQ(d.name)}','${escapeQ(d.description || '')}')" title="Edit"><i class="fas fa-edit"></i></button>
        <button class="btn-icon delete" onclick="confirmDeleteDept(${d.id},'${escapeQ(d.name)}')" title="Delete"><i class="fas fa-trash"></i></button>
      </div>
    </div>
  `).join('');
}

function getDeptIcon(name) {
  const icons = {
    'administration': 'building', 'emergency': 'ambulance', 'cardiology': 'heartbeat',
    'neurology': 'brain', 'orthopedics': 'bone', 'pediatrics': 'baby',
    'gynecology': 'venus', 'radiology': 'x-ray', 'pharmacy': 'pills',
    'laboratory': 'flask', 'nursing': 'user-nurse', 'housekeeping': 'broom',
    'security': 'shield-alt', 'it department': 'laptop-code', 'accounts': 'calculator'
  };
  return icons[name.toLowerCase()] || 'hospital';
}

function openDeptModal() {
  document.getElementById('dm_id').value = '';
  document.getElementById('dm_name').value = '';
  document.getElementById('dm_desc').value = '';
  document.getElementById('deptModalTitle').textContent = 'Add Department';
  openModal('deptModal');
}

function editDepartment(id, name, desc) {
  document.getElementById('dm_id').value = id;
  document.getElementById('dm_name').value = name;
  document.getElementById('dm_desc').value = desc;
  document.getElementById('deptModalTitle').textContent = 'Edit Department';
  openModal('deptModal');
}

async function saveDepartment() {
  const id = document.getElementById('dm_id').value;
  const data = {
    name: document.getElementById('dm_name').value,
    description: document.getElementById('dm_desc').value
  };
  if (!data.name) return toast('Department name is required', 'warning');

  let result;
  if (id) {
    result = await api(`${API.departments}?id=${id}`, 'PUT', data);
  } else {
    result = await api(API.departments, 'POST', data);
  }

  if (result.success) {
    toast(result.message, 'success');
    closeModal('deptModal');
    state.departments = [];
    await loadDepartments();
    loadDepartmentsPage();
  } else {
    toast(result.message, 'error');
  }
}

function confirmDeleteDept(id, name) {
  document.getElementById('deleteModalMsg').textContent = `Delete department "${name}"? All staff in this department will have no department assigned.`;
  document.getElementById('confirmDeleteBtn').onclick = async () => {
    const result = await api(`${API.departments}?id=${id}`, 'DELETE');
    closeModal('deleteModal');
    if (result.success) {
      toast(result.message, 'success');
      state.departments = [];
      await loadDepartments();
      loadDepartmentsPage();
    } else {
      toast(result.message, 'error');
    }
  };
  openModal('deleteModal');
}

// ===== REPORTS =====
async function generateReport(type) {
  const output = document.getElementById('reportOutput');
  const content = document.getElementById('reportContent');
  output.style.display = 'block';
  content.innerHTML = '<div class="loading-spinner"><i class="fas fa-spinner fa-spin"></i> Generating report...</div>';

  if (type === 'staff-full' || type === 'active-staff') {
    const status = type === 'active-staff' ? '&status=Active' : '';
    const data = await api(`${API.staff}?action=list&limit=9999${status}`);
    if (!data.success) return;
    const staffList = data.data;
    content.innerHTML = `
      <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:1rem">
        <h2 style="font-size:1.2rem;font-weight:700">${type === 'active-staff' ? 'Active Staff Report' : 'Full Staff Report'} — ${new Date().toLocaleDateString('en-IN')}</h2>
        <button class="btn btn-outline btn-sm" onclick="window.print()"><i class="fas fa-print"></i> Print</button>
      </div>
      <div class="table-responsive">
      <table class="data-table" style="font-size:.8rem">
        <thead><tr>
          <th>Staff ID</th><th>Name</th><th>Department</th><th>Designation</th>
          <th>Phone</th><th>Joining Date</th><th>Status</th><th>Type</th>
        </tr></thead>
        <tbody>
          ${staffList.map(s => `
            <tr>
              <td style="font-family:monospace;font-weight:700">${s.staff_id}</td>
              <td>${s.full_name}</td>
              <td>${s.department_name || '—'}</td>
              <td>${s.designation}</td>
              <td>${s.phone}</td>
              <td>${formatDate(s.joining_date)}</td>
              <td>${statusBadge(s.status)}</td>
              <td>${s.employment_type}</td>
            </tr>
          `).join('')}
        </tbody>
      </table>
      </div>
      <p style="margin-top:1rem;font-size:.8rem;color:var(--text-muted)">Total: ${staffList.length} records</p>
    `;
  } else if (type === 'transfer-report') {
    const data = await api(`${API.transfers}?action=list&limit=9999`);
    if (!data.success) return;
    const transfers = data.data;
    content.innerHTML = `
      <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:1rem">
        <h2 style="font-size:1.2rem;font-weight:700">Transfer Report — ${new Date().toLocaleDateString('en-IN')}</h2>
        <button class="btn btn-outline btn-sm" onclick="window.print()"><i class="fas fa-print"></i> Print</button>
      </div>
      <div class="table-responsive">
      <table class="data-table" style="font-size:.8rem">
        <thead><tr>
          <th>Transfer No</th><th>Staff Name</th><th>From Dept</th><th>To Dept</th>
          <th>Transfer Date</th><th>Approved By</th><th>Status</th>
        </tr></thead>
        <tbody>
          ${transfers.map(t => `
            <tr>
              <td style="font-family:monospace;font-weight:700">${t.transfer_no}</td>
              <td>${t.full_name}</td>
              <td>${t.from_dept_name || '—'}</td>
              <td>${t.to_dept_name || '—'}</td>
              <td>${formatDate(t.transfer_date)}</td>
              <td>${t.approved_by || '—'}</td>
              <td>${transferStatusBadge(t.status)}</td>
            </tr>
          `).join('')}
        </tbody>
      </table>
      </div>
      <p style="margin-top:1rem;font-size:.8rem;color:var(--text-muted)">Total: ${transfers.length} records</p>
    `;
  } else if (type === 'dept-report') {
    if (!state.departments.length) await loadDepartments();
    const statsData = await api(`${API.staff}?action=stats`);
    const deptCounts = {};
    if (statsData.success) statsData.data.dept_stats.forEach(d => deptCounts[d.name] = d.count);
    content.innerHTML = `
      <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:1rem">
        <h2 style="font-size:1.2rem;font-weight:700">Department Report — ${new Date().toLocaleDateString('en-IN')}</h2>
        <button class="btn btn-outline btn-sm" onclick="window.print()"><i class="fas fa-print"></i> Print</button>
      </div>
      <div class="table-responsive">
      <table class="data-table">
        <thead><tr><th>#</th><th>Department</th><th>Staff Count</th></tr></thead>
        <tbody>
          ${state.departments.map((d, i) => `
            <tr>
              <td>${i + 1}</td>
              <td>${d.name}</td>
              <td><strong>${deptCounts[d.name] || 0}</strong></td>
            </tr>
          `).join('')}
        </tbody>
      </table>
      </div>
    `;
  }
}

// ===== PAGINATION =====
function renderPagination(containerId, current, total, onClick) {
  const el = document.getElementById(containerId);
  if (!el || total <= 1) { if (el) el.innerHTML = ''; return; }

  let html = '';
  html += `<button class="page-btn" onclick="(${onClick.toString()})(${current - 1})" ${current <= 1 ? 'disabled' : ''}><i class="fas fa-chevron-left"></i></button>`;

  let start = Math.max(1, current - 2);
  let end = Math.min(total, current + 2);
  if (start > 1) html += `<button class="page-btn" onclick="(${onClick.toString()})(1)">1</button>`;
  if (start > 2) html += `<span style="padding:.25rem">...</span>`;
  for (let i = start; i <= end; i++) {
    html += `<button class="page-btn ${i === current ? 'active' : ''}" onclick="(${onClick.toString()})(${i})">${i}</button>`;
  }
  if (end < total - 1) html += `<span style="padding:.25rem">...</span>`;
  if (end < total) html += `<button class="page-btn" onclick="(${onClick.toString()})(${total})">${total}</button>`;

  html += `<button class="page-btn" onclick="(${onClick.toString()})(${current + 1})" ${current >= total ? 'disabled' : ''}><i class="fas fa-chevron-right"></i></button>`;
  el.innerHTML = html;
}

// ===== BADGE HELPERS =====
function statusBadge(status) {
  const classes = {
    'Active': 'badge-active', 'Inactive': 'badge-inactive', 'Transferred': 'badge-transferred',
    'Resigned': 'badge-resigned', 'Retired': 'badge-retired'
  };
  return `<span class="badge ${classes[status] || 'badge-inactive'}">${status}</span>`;
}

function transferStatusBadge(status) {
  const classes = {
    'Pending': 'badge-pending', 'Approved': 'badge-approved',
    'Rejected': 'badge-rejected', 'Completed': 'badge-completed'
  };
  return `<span class="badge ${classes[status] || ''}">${status}</span>`;
}

// ===== DATE HELPERS =====
function formatDate(date) {
  if (!date) return '—';
  return new Date(date).toLocaleDateString('en-IN', { day: '2-digit', month: 'short', year: 'numeric' });
}

function formatDateTime(dt) {
  if (!dt) return '—';
  return new Date(dt).toLocaleString('en-IN', { day: '2-digit', month: 'short', year: 'numeric', hour: '2-digit', minute: '2-digit' });
}

function escapeQ(str) { return str ? str.replace(/'/g, "\\'").replace(/"/g, '&quot;') : ''; }

// ===== GLOBAL SEARCH =====
document.getElementById('globalSearch').addEventListener('keydown', function (e) {
  if (e.key === 'Enter' && this.value) {
    showPage('staff-list');
    setTimeout(() => {
      document.getElementById('staffSearch').value = this.value;
      loadStaff();
    }, 200);
  }
});

// ===== SIDEBAR TOGGLE =====
document.getElementById('sidebarToggle').addEventListener('click', () => {
  document.getElementById('sidebar').classList.toggle('collapsed');
});
document.getElementById('mobileToggle').addEventListener('click', () => {
  document.getElementById('sidebar').classList.toggle('mobile-open');
});

// Close sidebar on outside click (mobile)
document.addEventListener('click', (e) => {
  const sidebar = document.getElementById('sidebar');
  const mt = document.getElementById('mobileToggle');
  if (window.innerWidth <= 768 && !sidebar.contains(e.target) && !mt.contains(e.target)) {
    sidebar.classList.remove('mobile-open');
  }
});

// ===== INIT =====
document.addEventListener('DOMContentLoaded', async () => {
  updateClock();
  setInterval(updateClock, 1000);
  await loadDepartments();
  refreshDashboard();
  showPage('dashboard');
});
