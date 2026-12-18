/**
 * validation.js
 * ตรวจสอบความถูกต้องของฟอร์มฝั่ง Frontend (Client-side Form Validation)
 */

(function (global) {
  'use strict';

  function setFieldError(inputId, errorId, message) {
    const input = document.getElementById(inputId);
    const errorEl = document.getElementById(errorId);
    if (input) {
      if (message) {
        input.classList.add('is-invalid');
        input.setAttribute('aria-invalid', 'true');
        if (errorId) input.setAttribute('aria-describedby', errorId);
      } else {
        input.classList.remove('is-invalid');
        input.removeAttribute('aria-invalid');
      }
    }
    if (errorEl) {
      errorEl.textContent = message || '';
    }
  }

  function clearFormErrors(formEl) {
    if (!formEl) return;
    formEl.querySelectorAll('.is-invalid').forEach((el) => {
      el.classList.remove('is-invalid');
      el.removeAttribute('aria-invalid');
    });
    formEl.querySelectorAll('.form-error').forEach((el) => {
      el.textContent = '';
    });
  }

  function validatePlantForm(values, todayISO) {
    let isValid = true;

    // ชื่อเล่นต้นไม้
    const name = (values.name || '').trim();
    if (!name) {
      setFieldError('plant-name', 'error-plant-name', 'กรุณาระบุชื่อเล่นต้นไม้');
      isValid = false;
    } else if (name.length < 2) {
      setFieldError('plant-name', 'error-plant-name', 'ชื่อต้นไม้ต้องมีอย่างน้อย 2 ตัวอักษร');
      isValid = false;
    } else {
      setFieldError('plant-name', 'error-plant-name', '');
    }

    // ชนิด / สายพันธุ์
    const species = (values.species || '').trim();
    if (!species) {
      setFieldError('plant-species', 'error-plant-species', 'กรุณาระบุชนิดหรือสายพันธุ์');
      isValid = false;
    } else if (species.length < 2) {
      setFieldError('plant-species', 'error-plant-species', 'ชนิดต้นไม้ต้องมีอย่างน้อย 2 ตัวอักษร');
      isValid = false;
    } else {
      setFieldError('plant-species', 'error-plant-species', '');
    }

    // ตำแหน่งที่วาง
    if (!values.location) {
      setFieldError('plant-location', 'error-plant-location', 'กรุณาเลือกตำแหน่งที่วางต้นไม้');
      isValid = false;
    } else {
      setFieldError('plant-location', 'error-plant-location', '');
    }

    // วันที่ได้มา
    if (!values.acquiredDate) {
      setFieldError('plant-acquired', 'error-plant-acquired', 'กรุณาระบุวันที่ได้มา');
      isValid = false;
    } else if (values.acquiredDate > todayISO) {
      setFieldError('plant-acquired', 'error-plant-acquired', 'วันที่ได้มาต้องไม่เป็นวันในอนาคต');
      isValid = false;
    } else {
      setFieldError('plant-acquired', 'error-plant-acquired', '');
    }

    // รอบรดน้ำ (1 - 90 วัน)
    const waterDays = Number(values.waterIntervalDays);
    if (!values.waterIntervalDays || !Number.isInteger(waterDays) || waterDays < 1 || waterDays > 90) {
      setFieldError('plant-water-days', 'error-plant-water-days', 'กรุณากรอกจำนวนวันเป็นเลข 1–90');
      isValid = false;
    } else {
      setFieldError('plant-water-days', 'error-plant-water-days', '');
    }

    // รอบใส่ปุ๋ย (1 - 180 วัน ถ้ากรอก)
    if (values.fertilizeIntervalDays !== '' && values.fertilizeIntervalDays !== null) {
      const fertDays = Number(values.fertilizeIntervalDays);
      if (!Number.isInteger(fertDays) || fertDays < 1 || fertDays > 180) {
        setFieldError('plant-fert-days', 'error-plant-fert-days', 'กรุณากรอกจำนวนวันเป็นเลข 1–180');
        isValid = false;
      } else {
        setFieldError('plant-fert-days', 'error-plant-fert-days', '');
      }
    } else {
      setFieldError('plant-fert-days', 'error-plant-fert-days', '');
    }

    return isValid;
  }

  function validateDiaryForm(note, file) {
    let isValid = true;
    const trimmed = (note || '').trim();

    if (!trimmed) {
      setFieldError('diary-note', 'error-diary-note', 'กรุณากรอกรายละเอียดหรืออาการที่พบ');
      isValid = false;
    } else if (trimmed.length < 3) {
      setFieldError('diary-note', 'error-diary-note', 'กรุณากรอกอย่างน้อย 3 ตัวอักษร');
      isValid = false;
    } else {
      setFieldError('diary-note', 'error-diary-note', '');
    }

    if (file) {
      const maxBytes = 5 * 1024 * 1024;
      if (!file.type.startsWith('image/')) {
        setFieldError('diary-photo', 'error-diary-photo', 'กรุณาเลือกไฟล์รูปภาพเท่านั้น (JPG, PNG, WEBP)');
        isValid = false;
      } else if (file.size > maxBytes) {
        setFieldError('diary-photo', 'error-diary-photo', 'ขนาดไฟล์ต้องไม่เกิน 5 MB');
        isValid = false;
      } else {
        setFieldError('diary-photo', 'error-diary-photo', '');
      }
    } else {
      setFieldError('diary-photo', 'error-diary-photo', '');
    }

    return isValid;
  }

  global.BaiMaiValidation = {
    clearFormErrors,
    validatePlantForm,
    validateDiaryForm
  };
})(window);
