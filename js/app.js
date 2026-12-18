/**
 * app.js
 * ตรรกะหลักของ Frontend Prototype (Navigation, State จำลอง, Rendering, Events)
 */

(function () {
  'use strict';

  const {
    getTodayISO,
    addDaysISO,
    diffDaysFromToday,
    formatThaiDate,
    PLANT_GUIDE,
    createInitialPlants
  } = window.BaiMaiData;

  const {
    clearFormErrors,
    validatePlantForm,
    validateDiaryForm
  } = window.BaiMaiValidation;

  const initialData = window.BAIMAI_INITIAL_DATA || null;
  const isDbConnected = Boolean(initialData && initialData.dbConnected);
  const guideList = (initialData && Array.isArray(initialData.guides) && initialData.guides.length > 0)
    ? initialData.guides
    : PLANT_GUIDE;

  // State หลัก (ดึงจากฐานข้อมูลจริงผ่าน index.php หรือ fallback เป็น mockData เมื่อเปิด index.html)
  const state = {
    plants: initialData && Array.isArray(initialData.plants)
      ? initialData.plants
      : createInitialPlants(),
    activeRoute: 'dashboard',
    selectedPlantId: null,
    doneTodayCount: initialData && typeof initialData.doneTodayCount === 'number'
      ? initialData.doneTodayCount
      : 0
  };

  // Helper: ป้องกัน XSS เมื่อแสดงข้อความจากผู้ใช้
  function escapeHtml(str) {
    return String(str)
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;')
      .replace(/'/g, '&#39;');
  }

  function healthBadge(status) {
    if (status === 'watch') return '<span class="badge badge-warning">เฝ้าระวัง</span>';
    if (status === 'issue') return '<span class="badge badge-danger">มีปัญหา/โรค</span>';
    return '<span class="badge badge-success">ปกติ</span>';
  }

  function dueLabel(diffDays) {
    if (diffDays < 0) return `<span class="badge badge-danger">เกินกำหนด ${Math.abs(diffDays)} วัน</span>`;
    if (diffDays === 0) return '<span class="badge badge-info">ครบกำหนดวันนี้</span>';
    return `<span class="badge badge-neutral">อีก ${diffDays} วัน</span>`;
  }

  function showToast(message) {
    const container = document.getElementById('toast-container');
    const toast = document.createElement('div');
    toast.className = 'toast is-warning';
    toast.textContent = message;
    container.appendChild(toast);
    setTimeout(() => {
      toast.remove();
    }, 3500);
  }

  // ---------------- Navigation ----------------
  function navigateTo(route, plantId = null) {
    const validRoutes = ['dashboard', 'plants', 'plant-detail', 'schedule', 'guide', 'settings'];
    const target = validRoutes.includes(route) ? route : 'dashboard';
    state.activeRoute = target;
    if (plantId) state.selectedPlantId = plantId;

    document.querySelectorAll('.page-section').forEach((sec) => {
      sec.classList.toggle('active', sec.id === `section-${target}`);
    });

    const navRoute = target === 'plant-detail' ? 'plants' : target;
    document.querySelectorAll('.nav-link').forEach((link) => {
      link.classList.toggle('active', link.dataset.route === navRoute);
    });

    renderCurrentView();
    window.scrollTo({ top: 0, behavior: 'smooth' });
  }

  function renderCurrentView() {
    switch (state.activeRoute) {
      case 'dashboard':
        renderDashboard();
        break;
      case 'plants':
        renderPlants();
        break;
      case 'plant-detail':
        renderPlantDetail();
        break;
      case 'schedule':
        renderSchedule();
        break;
      case 'guide':
        renderGuide();
        break;
      default:
        break;
    }
  }

  // ---------------- Care Tasks Helper ----------------
  function getCareTasks() {
    const tasks = [];
    state.plants.forEach((plant) => {
      const waterDiff = diffDaysFromToday(plant.nextWaterDate);
      tasks.push({
        plantId: plant.id,
        plantName: plant.name,
        location: plant.location,
        type: 'water',
        typeLabel: 'รดน้ำ',
        icon: '💧',
        dueDate: plant.nextWaterDate,
        diffDays: waterDiff
      });

      if (plant.nextFertilizeDate) {
        const fertDiff = diffDaysFromToday(plant.nextFertilizeDate);
        tasks.push({
          plantId: plant.id,
          plantName: plant.name,
          location: plant.location,
          type: 'fertilize',
          typeLabel: 'ใส่ปุ๋ย',
          icon: '🌱',
          dueDate: plant.nextFertilizeDate,
          diffDays: fertDiff
        });
      }
    });
    return tasks.sort((a, b) => a.diffDays - b.diffDays);
  }

  function markTaskDone(plantId, taskType) {
    if (isDbConnected) {
      showToast('การอัปเดตสถานะการดูแล (UPDATE) ยังไม่เปิดใช้งานในสัปดาห์นี้');
      return;
    }

    const plant = state.plants.find((p) => p.id === plantId);
    if (!plant) return;

    const today = getTodayISO();
    if (taskType === 'water') {
      plant.lastWateredDate = today;
      plant.nextWaterDate = addDaysISO(today, plant.waterIntervalDays);
    } else if (taskType === 'fertilize') {
      plant.nextFertilizeDate = addDaysISO(today, plant.fertilizeIntervalDays || 14);
    }

    state.doneTodayCount += 1;
    showToast(`จำลองบันทึก "${taskType === 'water' ? 'รดน้ำ' : 'ใส่ปุ๋ย'}" สำหรับ ${plant.name} แล้ว (ข้อมูลชั่วคราว ไม่มี Backend)`);
    renderCurrentView();
  }

  function snoozeTask(plantId, taskType) {
    if (isDbConnected) {
      showToast('การเลื่อนตารางดูแล (UPDATE) ยังไม่เปิดใช้งานในสัปดาห์นี้');
      return;
    }

    const plant = state.plants.find((p) => p.id === plantId);
    if (!plant) return;

    const today = getTodayISO();
    if (taskType === 'water') {
      plant.nextWaterDate = addDaysISO(today, 1);
    } else if (taskType === 'fertilize') {
      plant.nextFertilizeDate = addDaysISO(today, 1);
    }

    showToast(`จำลองเลื่อนงานของ ${plant.name} ไปวันพรุ่งนี้แล้ว`);
    renderCurrentView();
  }

  // ---------------- Dashboard ----------------
  function renderDashboard() {
    document.getElementById('today-date-label').textContent =
      `วันนี้ ${formatThaiDate(getTodayISO())} • สรุปงานดูแลต้นไม้ของคุณ`;

    const allTasks = getCareTasks();
    const dueOrOverdue = allTasks.filter((t) => t.diffDays <= 0);
    const overdueCount = allTasks.filter((t) => t.diffDays < 0).length;
    const watchCount = state.plants.filter((p) => p.healthStatus !== 'healthy').length;

    document.getElementById('dashboard-stats').innerHTML = `
      <div class="stat-card is-info">
        <span class="stat-label">งานวันนี้ &amp; ค้างทำ</span>
        <span class="stat-value">${dueOrOverdue.length}</span>
      </div>
      <div class="stat-card is-danger">
        <span class="stat-label">เกินกำหนด</span>
        <span class="stat-value">${overdueCount}</span>
      </div>
      <div class="stat-card is-warning">
        <span class="stat-label">ควรเฝ้าระวัง</span>
        <span class="stat-value">${watchCount}</span>
      </div>
      <div class="stat-card is-success">
        <span class="stat-label">ทำแล้ววันนี้ (จำลอง)</span>
        <span class="stat-value">${state.doneTodayCount}</span>
      </div>
    `;

    const listEl = document.getElementById('dashboard-task-list');
    if (dueOrOverdue.length === 0) {
      listEl.innerHTML = `
        <div class="empty-state">
          <p style="font-size: 2rem; margin-bottom: var(--space-2);">✨</p>
          <p><strong>เยี่ยมมาก! ไม่มีงานรดน้ำหรือใส่ปุ๋ยที่ค้างในวันนี้</strong></p>
          <p class="form-hint">คุณสามารถดูตารางล่วงหน้าได้ที่แท็บ "ตารางดูแล"</p>
        </div>
      `;
      return;
    }

    listEl.innerHTML = dueOrOverdue
      .map(
        (task) => `
      <article class="task-item ${task.diffDays < 0 ? 'is-overdue' : ''}">
        <div>
          <div class="task-top">
            <span class="task-title">${task.icon} ${escapeHtml(task.typeLabel)}: ${escapeHtml(task.plantName)}</span>
            ${dueLabel(task.diffDays)}
          </div>
          <p class="task-meta">ตำแหน่ง: ${escapeHtml(task.location)} • กำหนด: ${formatThaiDate(task.dueDate)}</p>
        </div>
        <div class="task-actions">
          <button type="button" class="btn btn-primary btn-sm" data-action="done" data-id="${task.plantId}" data-type="${task.type}">
            ✓ ทำแล้ว
          </button>
          <button type="button" class="btn btn-secondary btn-sm" data-action="snooze" data-id="${task.plantId}" data-type="${task.type}">
            เลื่อนพรุ่งนี้
          </button>
        </div>
      </article>
    `
      )
      .join('');
  }

  // ---------------- My Plants ----------------
  function renderPlants() {
    const query = (document.getElementById('plant-search').value || '').trim().toLowerCase();
    const statusFilter = document.getElementById('plant-filter-status').value;

    const filtered = state.plants.filter((p) => {
      const matchQuery =
        !query ||
        p.name.toLowerCase().includes(query) ||
        p.species.toLowerCase().includes(query) ||
        p.location.toLowerCase().includes(query);
      const matchStatus = statusFilter === 'all' || p.healthStatus === statusFilter;
      return matchQuery && matchStatus;
    });

    const gridEl = document.getElementById('plants-grid');
    if (filtered.length === 0) {
      gridEl.innerHTML = `
        <div class="empty-state" style="grid-column: 1 / -1;">
          <p>ไม่พบต้นไม้ที่ตรงกับเงื่อนไข</p>
        </div>
      `;
      return;
    }

    gridEl.innerHTML = filtered
      .map((plant) => {
        const diff = diffDaysFromToday(plant.nextWaterDate);
        return `
        <article class="card plant-card">
          <div class="plant-thumb" aria-hidden="true">${plant.emoji || '🪴'}</div>
          <div class="plant-header">
            <div>
              <h2 class="plant-name">${escapeHtml(plant.name)}</h2>
              <p class="plant-species">${escapeHtml(plant.species)}</p>
            </div>
            ${healthBadge(plant.healthStatus)}
          </div>
          <div class="plant-info-list">
            <span class="badge badge-neutral">📍 ${escapeHtml(plant.location)}</span>
            ${dueLabel(diff)}
          </div>
          <p class="task-meta">รดน้ำทุก ${plant.waterIntervalDays} วัน • ถัดไป: ${formatThaiDate(plant.nextWaterDate)}</p>
          <div class="plant-actions">
            <button type="button" class="btn btn-outline btn-sm" data-view-plant="${plant.id}">
              ดูรายละเอียด &amp; ไดอารี่
            </button>
          </div>
        </article>
      `;
      })
      .join('');
  }

  // ---------------- Plant Detail & Diary ----------------
  function renderPlantDetail() {
    const plant = state.plants.find((p) => p.id === state.selectedPlantId);
    if (!plant) {
      navigateTo('plants');
      return;
    }

    const diaryPlantIdInput = document.getElementById('diary-plant-id');
    if (diaryPlantIdInput) {
      diaryPlantIdInput.value = plant.id;
    }

    const diaryPlantNameInput = document.getElementById('diary-plant-name');
    if (diaryPlantNameInput) {
      diaryPlantNameInput.value = plant.name;
    }

    const detailEl = document.getElementById('plant-detail-card');
    detailEl.innerHTML = `
      <div style="display: flex; flex-wrap: wrap; gap: var(--space-4); align-items: center; justify-content: space-between;">
        <div style="display: flex; gap: var(--space-4); align-items: center;">
          <div style="font-size: 3rem; background: var(--color-primary-surface); width: 72px; height: 72px; border-radius: var(--radius-md); display: flex; align-items: center; justify-content: center;">
            ${plant.emoji || '🪴'}
          </div>
          <div>
            <div style="display: flex; align-items: center; gap: var(--space-2); flex-wrap: wrap;">
              <h1 id="detail-plant-name" class="section-title">${escapeHtml(plant.name)}</h1>
              ${healthBadge(plant.healthStatus)}
            </div>
            <p class="plant-species">${escapeHtml(plant.species)} • 📍 ${escapeHtml(plant.location)}</p>
            <p class="task-meta">ได้มาเมื่อ ${formatThaiDate(plant.acquiredDate)} • รดน้ำทุก ${plant.waterIntervalDays} วัน</p>
          </div>
        </div>
        <div style="display: flex; gap: var(--space-2); flex-wrap: wrap;">
          <button type="button" class="btn btn-primary btn-sm" id="btn-detail-water">💧 รดน้ำแล้ว (จำลอง)</button>
        </div>
      </div>
      ${plant.notes ? `<p style="margin-top: var(--space-3); padding-top: var(--space-3); border-top: 1px solid var(--color-border);" class="task-meta"><strong>หมายเหตุ:</strong> ${escapeHtml(plant.notes)}</p>` : ''}
    `;

    document.getElementById('btn-detail-water').addEventListener('click', () => {
      markTaskDone(plant.id, 'water');
    });

    const timelineEl = document.getElementById('plant-diary-timeline');
    if (!plant.diary || plant.diary.length === 0) {
      timelineEl.innerHTML = '<div class="empty-state">ยังไม่มีบันทึกไดอารี่สำหรับต้นนี้</div>';
      return;
    }

    timelineEl.innerHTML = plant.diary
      .map(
        (entry) => `
      <div class="timeline-item">
        <div class="timeline-date">${formatThaiDate(entry.date)} • ${healthBadge(entry.health)}</div>
        <p>${escapeHtml(entry.note)}</p>
        ${entry.photoUrl ? `<img src="${escapeHtml(entry.photoUrl)}" alt="ภาพบันทึกอาการต้นไม้" class="timeline-photo">` : ''}
      </div>
    `
      )
      .join('');
  }

  // ---------------- Schedule ----------------
  function renderSchedule() {
    const tasks = getCareTasks();
    const listEl = document.getElementById('schedule-full-list');

    if (tasks.length === 0) {
      listEl.innerHTML = '<div class="empty-state">ยังไม่มีตารางดูแล</div>';
      return;
    }

    listEl.innerHTML = tasks
      .map(
        (task) => `
      <article class="task-item ${task.diffDays < 0 ? 'is-overdue' : ''}">
        <div>
          <div class="task-top">
            <span class="task-title">${task.icon} ${escapeHtml(task.typeLabel)}: ${escapeHtml(task.plantName)}</span>
            ${dueLabel(task.diffDays)}
          </div>
          <p class="task-meta">กำหนดวันที่ ${formatThaiDate(task.dueDate)} • ตำแหน่ง: ${escapeHtml(task.location)}</p>
        </div>
        <div class="task-actions">
          <button type="button" class="btn btn-outline btn-sm" data-action="done" data-id="${task.plantId}" data-type="${task.type}">
            ✓ ทำแล้ว
          </button>
        </div>
      </article>
    `
      )
      .join('');
  }

  // ---------------- Care Guide ----------------
  function renderGuide() {
    const query = (document.getElementById('guide-search').value || '').trim().toLowerCase();
    const items = guideList.filter(
      (g) => !query || g.name.toLowerCase().includes(query) || g.tip.toLowerCase().includes(query)
    );

    const gridEl = document.getElementById('guide-grid');
    if (items.length === 0) {
      gridEl.innerHTML = '<div class="empty-state" style="grid-column: 1 / -1;">ไม่พบข้อมูลพันธุ์ไม้ที่ค้นหา</div>';
      return;
    }

    gridEl.innerHTML = items
      .map(
        (g) => `
      <article class="card plant-card">
        <div style="font-size: 2.25rem;">${g.emoji}</div>
        <h2 class="plant-name">${escapeHtml(g.name)}</h2>
        <p class="task-meta">💧 รดน้ำแนะนำ: ทุก ${g.waterIntervalDays} วัน</p>
        <p class="task-meta">☀️ แสง: ${escapeHtml(g.light)}</p>
        <p class="task-meta">💨 ความชื้น: ${escapeHtml(g.humidity)}</p>
        <p class="form-hint">${escapeHtml(g.tip)}</p>
        <button type="button" class="btn btn-outline btn-sm" data-use-guide="${g.id}" style="margin-top: auto;">
          + ใช้ค่านี้เพิ่มต้นไม้
        </button>
      </article>
    `
      )
      .join('');
  }

  // ---------------- Plant Modal (Add / Edit) ----------------
  const plantModal = document.getElementById('plant-modal');
  const plantForm = document.getElementById('plant-form');

  function populateGuidePreset() {
    const select = document.getElementById('plant-species-preset');
    guideList.forEach((g) => {
      const opt = document.createElement('option');
      opt.value = g.id;
      opt.textContent = `${g.emoji} ${g.name} (รดน้ำทุก ${g.waterIntervalDays} วัน)`;
      select.appendChild(opt);
    });
  }

  function openPlantModal(plantToEdit = null, guideId = null) {
    clearFormErrors(plantForm);
    plantForm.reset();

    if (plantToEdit) {
      document.getElementById('plant-modal-title').textContent = 'แก้ไขข้อมูลต้นไม้ (จำลอง)';
      document.getElementById('plant-id').value = plantToEdit.id;
      document.getElementById('plant-name').value = plantToEdit.name;
      document.getElementById('plant-species').value = plantToEdit.species;
      document.getElementById('plant-location').value = plantToEdit.location;
      document.getElementById('plant-acquired').value = plantToEdit.acquiredDate;
      document.getElementById('plant-water-days').value = plantToEdit.waterIntervalDays;
      document.getElementById('plant-fert-days').value = plantToEdit.fertilizeIntervalDays || 14;
      document.getElementById('plant-health').value = plantToEdit.healthStatus;
      document.getElementById('plant-notes').value = plantToEdit.notes || '';
    } else {
      document.getElementById('plant-modal-title').textContent = isDbConnected
        ? 'เพิ่มต้นไม้ใหม่'
        : 'เพิ่มต้นไม้ใหม่ (จำลอง)';
      document.getElementById('plant-id').value = '';
      document.getElementById('plant-acquired').value = getTodayISO();

      if (guideId) {
        const guide = guideList.find((g) => g.id === guideId);
        if (guide) {
          document.getElementById('plant-species-preset').value = guide.id;
          document.getElementById('plant-species').value = guide.name;
          document.getElementById('plant-water-days').value = guide.waterIntervalDays;
          document.getElementById('plant-fert-days').value = guide.fertilizeIntervalDays;
        }
      }
    }

    plantModal.classList.add('open');
    document.getElementById('plant-name').focus();
  }

  function closePlantModal() {
    plantModal.classList.remove('open');
  }

  // ---------------- Event Listeners ----------------
  function initEvents() {
    // Navigation links
    document.querySelectorAll('.nav-link').forEach((link) => {
      link.addEventListener('click', (e) => {
        e.preventDefault();
        navigateTo(link.dataset.route);
      });
    });

    // Open Add Plant Modal buttons
    ['btn-add-plant-sidebar', 'btn-add-plant-mobile', 'btn-add-plant-page'].forEach((id) => {
      document.getElementById(id).addEventListener('click', () => openPlantModal());
    });

    document.getElementById('btn-close-plant-modal').addEventListener('click', closePlantModal);
    document.getElementById('btn-cancel-plant-modal').addEventListener('click', closePlantModal);

    // Preset auto-fill (US1)
    document.getElementById('plant-species-preset').addEventListener('change', (e) => {
      const guide = guideList.find((g) => g.id === e.target.value);
      if (guide) {
        document.getElementById('plant-species').value = guide.name;
        document.getElementById('plant-water-days').value = guide.waterIntervalDays;
        document.getElementById('plant-fert-days').value = guide.fertilizeIntervalDays ?? '';
      }
    });

    // Submit Add/Edit Plant Form with Client-side Validation before PHP POST
    plantForm.addEventListener('submit', (e) => {
      const today = getTodayISO();
      const values = {
        id: document.getElementById('plant-id').value,
        name: document.getElementById('plant-name').value,
        species: document.getElementById('plant-species').value,
        location: document.getElementById('plant-location').value,
        acquiredDate: document.getElementById('plant-acquired').value,
        waterIntervalDays: document.getElementById('plant-water-days').value,
        fertilizeIntervalDays: document.getElementById('plant-fert-days').value,
        healthStatus: document.getElementById('plant-health').value,
        notes: document.getElementById('plant-notes').value
      };

      if (!validatePlantForm(values, today)) {
        e.preventDefault();
        showToast('กรุณาตรวจสอบข้อมูลในฟอร์มให้ถูกต้อง');
      }
    });

    // Event delegation for task lists (Dashboard & Schedule)
    document.addEventListener('click', (e) => {
      const actionBtn = e.target.closest('[data-action]');
      if (actionBtn) {
        const { action, id, type } = actionBtn.dataset;
        if (action === 'done') markTaskDone(id, type);
        if (action === 'snooze') snoozeTask(id, type);
      }

      const viewBtn = e.target.closest('[data-view-plant]');
      if (viewBtn) {
        navigateTo('plant-detail', viewBtn.dataset.viewPlant);
      }

      const guideBtn = e.target.closest('[data-use-guide]');
      if (guideBtn) {
        openPlantModal(null, guideBtn.dataset.useGuide);
      }
    });

    // Plant detail actions
    document.getElementById('btn-back-to-plants').addEventListener('click', () => navigateTo('plants'));

    document.getElementById('btn-edit-current-plant').addEventListener('click', () => {
      if (isDbConnected) {
        showToast('การแก้ไขข้อมูลต้นไม้ (UPDATE) ยังไม่เปิดใช้งานในสัปดาห์นี้');
        return;
      }
      const plant = state.plants.find((p) => p.id === state.selectedPlantId);
      if (plant) openPlantModal(plant);
    });

    document.getElementById('btn-delete-current-plant').addEventListener('click', () => {
      if (isDbConnected) {
        showToast('การลบข้อมูลต้นไม้ (DELETE) ยังไม่เปิดใช้งานในสัปดาห์นี้');
        return;
      }
      const plant = state.plants.find((p) => p.id === state.selectedPlantId);
      if (!plant) return;
      if (window.confirm(`ต้องการจำลองการลบ "${plant.name}" ออกจากรายการชั่วคราวหรือไม่?`)) {
        state.plants = state.plants.filter((p) => p.id !== plant.id);
        showToast(`จำลองลบ "${plant.name}" ออกจากหน่วยความจำแล้ว`);
        navigateTo('plants');
      }
    });

    // Diary Form with Client-side Validation before PHP POST
    const diaryForm = document.getElementById('diary-form');
    diaryForm.addEventListener('submit', (e) => {
      const plant = state.plants.find((p) => p.id === state.selectedPlantId);
      if (!plant) {
        e.preventDefault();
        return;
      }

      const note = document.getElementById('diary-note').value;
      const fileInput = document.getElementById('diary-photo');
      const file = fileInput.files[0] || null;

      if (!validateDiaryForm(note, file)) {
        e.preventDefault();
      }
    });

    // Search & Filters
    document.getElementById('plant-search').addEventListener('input', renderPlants);
    document.getElementById('plant-filter-status').addEventListener('change', renderPlants);
    document.getElementById('guide-search').addEventListener('input', renderGuide);

    // Onboarding Modal
    const onboardingModal = document.getElementById('onboarding-modal');
    document.getElementById('btn-open-onboarding').addEventListener('click', () => {
      onboardingModal.classList.add('open');
    });
    ['btn-close-onboarding', 'btn-start-using'].forEach((id) => {
      document.getElementById(id).addEventListener('click', () => {
        onboardingModal.classList.remove('open');
      });
    });

    // Settings: Export JSON & Reset Demo
    document.getElementById('btn-export-json').addEventListener('click', () => {
      const blob = new Blob([JSON.stringify(state.plants, null, 2)], { type: 'application/json' });
      const url = URL.createObjectURL(blob);
      const a = document.createElement('a');
      a.href = url;
      a.download = `baimai-mock-export-${getTodayISO()}.json`;
      a.click();
      URL.revokeObjectURL(url);
      showToast('ส่งออกไฟล์ JSON จากข้อมูลจำลองเรียบร้อย');
    });

    document.getElementById('btn-reset-demo').addEventListener('click', () => {
      if (isDbConnected) {
        window.location.reload();
        return;
      }
      state.plants = createInitialPlants();
      state.doneTodayCount = 0;
      showToast('รีเซ็ตข้อมูลจำลองกลับเป็นค่าเริ่มต้นแล้ว');
      renderCurrentView();
    });
  }

  // Initialize App
  document.addEventListener('DOMContentLoaded', () => {
    populateGuidePreset();
    initEvents();

    const params = new URLSearchParams(window.location.search);
    const plantIdParam = params.get('plant_id');
    const hashRoute = window.location.hash.replace('#', '');

    if (hashRoute === 'plant-detail' && plantIdParam) {
      navigateTo('plant-detail', plantIdParam);
    } else if (hashRoute) {
      navigateTo(hashRoute);
    } else {
      renderDashboard();
    }
  });
})();
