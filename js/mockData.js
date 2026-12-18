/**
 * mockData.js
 * ข้อมูลจำลองแทน Database สำหรับ Frontend Prototype (BaiMai)
 */

(function (global) {
  'use strict';

  function getTodayISO() {
    const now = new Date();
    const y = now.getFullYear();
    const m = String(now.getMonth() + 1).padStart(2, '0');
    const d = String(now.getDate()).padStart(2, '0');
    return `${y}-${m}-${d}`;
  }

  function addDaysISO(baseISO, days) {
    const [y, m, d] = baseISO.split('-').map(Number);
    const date = new Date(y, m - 1, d);
    date.setDate(date.getDate() + days);
    const ny = date.getFullYear();
    const nm = String(date.getMonth() + 1).padStart(2, '0');
    const nd = String(date.getDate()).padStart(2, '0');
    return `${ny}-${nm}-${nd}`;
  }

  function diffDaysFromToday(targetISO) {
    const today = getTodayISO();
    const [ty, tm, td] = today.split('-').map(Number);
    const [y, m, d] = targetISO.split('-').map(Number);
    const tDate = new Date(ty, tm - 1, td);
    const targetDate = new Date(y, m - 1, d);
    return Math.round((targetDate - tDate) / (1000 * 60 * 60 * 24));
  }

  function formatThaiDate(iso) {
    if (!iso) return '-';
    const [y, m, d] = iso.split('-').map(Number);
    const date = new Date(y, m - 1, d);
    return date.toLocaleDateString('th-TH', {
      year: 'numeric',
      month: 'short',
      day: 'numeric'
    });
  }

  const PLANT_GUIDE = [
    {
      id: 'monstera',
      name: 'มอนสเตอร่า (Monstera Deliciosa)',
      emoji: '🌿',
      waterIntervalDays: 4,
      fertilizeIntervalDays: 14,
      light: 'แสงรำไร / แดดเช้าอ่อนๆ',
      humidity: 'ปานกลาง-สูง (50–70%)',
      tip: 'รอให้หน้าดินแห้งประมาณ 1–2 นิ้วก่อนรดน้ำครั้งถัดไป'
    },
    {
      id: 'snake-plant',
      name: 'ลิ้นมังกร (Snake Plant)',
      emoji: '🪴',
      waterIntervalDays: 7,
      fertilizeIntervalDays: 30,
      light: 'แสงน้อยถึงแดดรำไร',
      humidity: 'ต่ำ-ปานกลาง',
      tip: 'ทนแล้งได้ดี ระวังอย่ารดน้ำบ่อยเกินไปจะทำให้รากเน่า'
    },
    {
      id: 'rubber-plant',
      name: 'ยางอินเดีย (Rubber Plant)',
      emoji: '🌱',
      waterIntervalDays: 5,
      fertilizeIntervalDays: 21,
      light: 'แสงสว่างมาก (ไม่โดนแดดตรงจัด)',
      humidity: 'ปานกลาง',
      tip: 'เช็ดฝุ่นบนใบเป็นประจำเพื่อให้สังเคราะห์แสงได้ดี'
    },
    {
      id: 'zz-plant',
      name: 'กวักมรกต (ZZ Plant)',
      emoji: '🍃',
      waterIntervalDays: 10,
      fertilizeIntervalDays: 30,
      light: 'แสงน้อยถึงปานกลาง',
      humidity: 'ต่ำ-ปานกลาง',
      tip: 'มีหัวใต้ดินเก็บน้ำได้ดี ควรรดเมื่อดินแห้งสนิท'
    },
    {
      id: 'cactus',
      name: 'แคคตัส (Cactus)',
      emoji: '🌵',
      waterIntervalDays: 7,
      fertilizeIntervalDays: 30,
      light: 'แดดจัดอย่างน้อย 4–6 ชม./วัน',
      humidity: 'ต่ำ',
      tip: 'ใช้ดินโปร่งระบายน้ำไว รดน้ำเฉพาะตอนดินแห้งสนิท'
    }
  ];

  function createInitialPlants() {
    const today = getTodayISO();
    return [
      {
        id: 'p-1',
        name: 'น้องมอนมุมห้อง',
        species: 'มอนสเตอร่า (Monstera Deliciosa)',
        emoji: '🌿',
        location: 'ห้องนั่งเล่น',
        acquiredDate: addDaysISO(today, -45),
        waterIntervalDays: 4,
        fertilizeIntervalDays: 14,
        nextWaterDate: addDaysISO(today, -1), // เกินกำหนด 1 วัน
        nextFertilizeDate: addDaysISO(today, 3),
        lastWateredDate: addDaysISO(today, -5),
        healthStatus: 'watch',
        notes: 'ปลายใบล่างมีสีเหลืองเล็กน้อย รอสังเกตอาการ',
        diary: [
          {
            id: 'd-101',
            date: addDaysISO(today, -2),
            note: 'พบปลายใบล่างเริ่มเหลือง 1 จุด ลดปริมาณน้ำลงเล็กน้อย',
            health: 'watch',
            photoUrl: ''
          },
          {
            id: 'd-100',
            date: addDaysISO(today, -10),
            note: 'แตกใบใหม่ 1 ใบ สีเขียวสด',
            health: 'healthy',
            photoUrl: ''
          }
        ]
      },
      {
        id: 'p-2',
        name: 'ยางอินเดียดำ',
        species: 'ยางอินเดีย (Rubber Plant)',
        emoji: '🌱',
        location: 'ระเบียง',
        acquiredDate: addDaysISO(today, -30),
        waterIntervalDays: 5,
        fertilizeIntervalDays: 21,
        nextWaterDate: today, // ถึงกำหนดวันนี้
        nextFertilizeDate: today, // ถึงกำหนดใส่ปุ๋ยวันนี้
        lastWateredDate: addDaysISO(today, -5),
        healthStatus: 'healthy',
        notes: 'โดนแดดเช้า 07:00-10:00 น.',
        diary: [
          {
            id: 'd-201',
            date: addDaysISO(today, -5),
            note: 'เช็ดใบและรดน้ำเรียบร้อย ใบแข็งแรงดี',
            health: 'healthy',
            photoUrl: ''
          }
        ]
      },
      {
        id: 'p-3',
        name: 'พี่มังกร',
        species: 'ลิ้นมังกร (Snake Plant)',
        emoji: '🪴',
        location: 'ห้องนอน',
        acquiredDate: addDaysISO(today, -90),
        waterIntervalDays: 7,
        fertilizeIntervalDays: 30,
        nextWaterDate: addDaysISO(today, 2),
        nextFertilizeDate: addDaysISO(today, 12),
        lastWateredDate: addDaysISO(today, -5),
        healthStatus: 'healthy',
        notes: 'ฟอกอากาศในห้องนอน รดน้ำสัปดาห์ละครั้ง',
        diary: []
      },
      {
        id: 'p-4',
        name: 'หนามจิ๋ว',
        species: 'แคคตัส (Cactus)',
        emoji: '🌵',
        location: 'โต๊ะทำงาน',
        acquiredDate: addDaysISO(today, -20),
        waterIntervalDays: 7,
        fertilizeIntervalDays: 30,
        nextWaterDate: today,
        nextFertilizeDate: addDaysISO(today, 10),
        lastWateredDate: addDaysISO(today, -7),
        healthStatus: 'issue',
        notes: 'โคนต้นนิ่มเล็กน้อย สงสัยความชื้นสะสม',
        diary: [
          {
            id: 'd-401',
            date: addDaysISO(today, -1),
            note: 'สังเกตพบคราบขาวเล็กๆ ที่โคนกระถาง แยกออกมารับลมแล้ว',
            health: 'issue',
            photoUrl: ''
          }
        ]
      }
    ];
  }

  global.BaiMaiData = {
    getTodayISO,
    addDaysISO,
    diffDaysFromToday,
    formatThaiDate,
    PLANT_GUIDE,
    createInitialPlants
  };
})(window);
