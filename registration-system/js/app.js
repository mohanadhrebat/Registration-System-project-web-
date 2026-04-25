// ─── SAMPLE DATA ─────────────────────────────────────────────────────────────

const COURSES = [
  { id: 1, code: 'CS101', title: 'Introduction to Programming', description: 'Fundamentals of programming using Python. Covers variables, control flow, functions, and basic data structures.', credits: 3, capacity: 40, enrolled: 38, prereqs: [], instructor: 'Dr. Ahmad Hasan' },
  { id: 2, code: 'CS201', title: 'Data Structures', description: 'Study of fundamental data structures including stacks, queues, linked lists, trees, and graphs with practical implementations.', credits: 3, capacity: 35, enrolled: 20, prereqs: [1], instructor: 'Dr. Reem Nasser' },
  { id: 3, code: 'CS301', title: 'Algorithms Analysis', description: 'Design and analysis of algorithms. Covers sorting, searching, dynamic programming, and graph algorithms.', credits: 3, capacity: 30, enrolled: 30, prereqs: [2], instructor: 'Dr. Khaled Jaber' },
  { id: 4, code: 'CS210', title: 'Database Systems', description: 'Introduction to database design using the relational model. Topics include SQL, normalization, and transaction management.', credits: 3, capacity: 40, enrolled: 25, prereqs: [1], instructor: 'Dr. Sara Odeh' },
  { id: 5, code: 'CS220', title: 'Web Development', description: 'Comprehensive introduction to web technologies including HTML, CSS, JavaScript, and server-side programming with PHP.', credits: 3, capacity: 45, enrolled: 42, prereqs: [1], instructor: 'Dr. Nidal Yousef' },
  { id: 6, code: 'CS310', title: 'Software Engineering', description: 'Principles and practices of software development, covering requirements analysis, design patterns, and testing methodologies.', credits: 3, capacity: 35, enrolled: 18, prereqs: [2, 4], instructor: 'Dr. Laila Barakat' },
  { id: 7, code: 'MATH101', title: 'Calculus I', description: 'Limits, derivatives, and integrals of single-variable functions with applications to engineering and science.', credits: 4, capacity: 50, enrolled: 44, prereqs: [], instructor: 'Dr. Fares Amara' },
  { id: 8, code: 'MATH201', title: 'Discrete Mathematics', description: 'Logic, set theory, combinatorics, graph theory, and proof techniques essential for computer science.', credits: 3, capacity: 40, enrolled: 31, prereqs: [], instructor: 'Dr. Hana Shalabi' },
];

const STUDENTS = [
  { id: 1, number: '2023001', name: 'Mohammed Al-Ahmad', email: 'mohammed@ppu.edu.ps', registered: [1, 2, 7], completed: [1, 7] },
  { id: 2, number: '2023002', name: 'Lina Barakat', email: 'lina@ppu.edu.ps', registered: [1, 8], completed: [] },
  { id: 3, number: '2023003', name: 'Omar Nasser', email: 'omar@ppu.edu.ps', registered: [4, 5, 7], completed: [1] },
  { id: 4, number: '2022015', name: 'Rania Hasan', email: 'rania@ppu.edu.ps', registered: [3, 6], completed: [1, 2, 4] },
  { id: 5, number: '2022028', name: 'Yazan Khalil', email: 'yazan@ppu.edu.ps', registered: [2, 5, 8], completed: [1] },
  { id: 6, number: '2023010', name: 'Nour Odeh', email: 'nour@ppu.edu.ps', registered: [1], completed: [] },
];

// Current logged-in student (simulation)
const CURRENT_STUDENT = STUDENTS[0];

// ─── UTILITIES ───────────────────────────────────────────────────────────────

function getCapacityPercent(c) {
  return Math.round((c.enrolled / c.capacity) * 100);
}

function getCapacityClass(c) {
  const p = getCapacityPercent(c);
  if (p >= 95) return 'high';
  if (p >= 70) return 'mid';
  return 'low';
}

function getCourseById(id) {
  return COURSES.find(c => c.id === id);
}

function getPrereqNames(prereqIds) {
  return prereqIds.map(id => {
    const c = getCourseById(id);
    return c ? c.code : 'Unknown';
  });
}

function hasPrereqsMet(course, student) {
  return course.prereqs.every(pid => student.completed.includes(pid));
}

function isRegistered(courseId, student) {
  return student.registered.includes(courseId);
}

function isFull(course) {
  return course.enrolled >= course.capacity;
}

// ─── TOAST NOTIFICATION ──────────────────────────────────────────────────────

function showToast(message, type = 'default') {
  const toast = document.getElementById('toast');
  if (!toast) return;
  const icons = { success: '✓', error: '✕', warning: '⚠', default: 'ℹ' };
  toast.innerHTML = `<span>${icons[type] || 'ℹ'}</span> ${message}`;
  toast.className = `show ${type}`;
  setTimeout(() => { toast.className = ''; }, 3200);
}

// ─── MODAL HELPERS ────────────────────────────────────────────────────────────

function openModal(id) {
  const overlay = document.getElementById(id);
  if (overlay) overlay.classList.add('open');
}

function closeModal(id) {
  const overlay = document.getElementById(id);
  if (overlay) overlay.classList.remove('open');
}

// ─── ACTIVE NAV LINK ──────────────────────────────────────────────────────────

function setActiveNav() {
  const currentPage = window.location.pathname.split('/').pop();
  document.querySelectorAll('.nav-link').forEach(link => {
    const href = link.getAttribute('href');
    if (href && href === currentPage) {
      link.classList.add('active');
    }
  });
}

document.addEventListener('DOMContentLoaded', () => {
  setActiveNav();

  // Close modal on overlay click
  document.querySelectorAll('.modal-overlay').forEach(overlay => {
    overlay.addEventListener('click', (e) => {
      if (e.target === overlay) overlay.classList.remove('open');
    });
  });
});
