// =====================================================
// AKADEMIKSPACE - SISTEM KUESIONER & INDEKS KEPUASAN
// =====================================================

document.addEventListener('DOMContentLoaded', () => {
    initAuthTabs();
    initLoginForm();
    initAdminLoginForm();
    initMobileSidebar();
    initNavigation();
    initQuickActionButtons();
    initLogout();

    if (window.CURRENT_USER) {
        initUserModule();
    } else if (window.CURRENT_ADMIN) {
        initAdminModule();
    }
});

function showToast(message, type = 'info') {
    const toast = document.getElementById('toast');
    if (!toast) return;
    toast.textContent = message;
    toast.className = `toast show ${type}`;
    setTimeout(() => {
        toast.className = 'toast';
    }, 4000);
}

// -----------------------------------------------------
// 1. AUTENTIKASI (USER & ADMIN)
// -----------------------------------------------------
function initAuthTabs() {
    const tabUser = document.getElementById('tabUserLogin');
    const tabAdmin = document.getElementById('tabAdminLogin');
    const userContainer = document.getElementById('userLoginFormContainer');
    const adminContainer = document.getElementById('adminLoginFormContainer');

    if (!tabUser || !tabAdmin) return;

    tabUser.addEventListener('click', () => {
        tabUser.classList.add('active');
        tabAdmin.classList.remove('active');
        userContainer.style.display = 'block';
        adminContainer.style.display = 'none';
    });

    tabAdmin.addEventListener('click', () => {
        tabAdmin.classList.add('active');
        tabUser.classList.remove('active');
        adminContainer.style.display = 'block';
        userContainer.style.display = 'none';
    });

    const togglePass = document.getElementById('togglePass');
    if (togglePass) {
        togglePass.addEventListener('click', () => {
            const pass = document.getElementById('password');
            pass.type = pass.type === 'password' ? 'text' : 'password';
            togglePass.textContent = pass.type === 'password' ? 'Lihat' : 'Sembunyikan';
        });
    }

    const toggleAdminPass = document.getElementById('toggleAdminPass');
    if (toggleAdminPass) {
        toggleAdminPass.addEventListener('click', () => {
            const pass = document.getElementById('adminPassword');
            pass.type = pass.type === 'password' ? 'text' : 'password';
            toggleAdminPass.textContent = pass.type === 'password' ? 'Lihat' : 'Sembunyikan';
        });
    }
}

function initLoginForm() {
    const form = document.getElementById('loginForm');
    if (!form) return;

    form.addEventListener('submit', async (e) => {
        e.preventDefault();
        const err = document.getElementById('loginError');
        const btn = document.getElementById('loginButton');
        err.textContent = '';
        btn.disabled = true;
        btn.innerHTML = 'Memverifikasi...';

        try {
            const res = await fetch('api.php?action=login', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({
                    username: form.username.value.trim(),
                    password: form.password.value
                })
            });
            const data = await res.json();
            if (data.ok) {
                window.location.reload();
            } else {
                err.textContent = data.message || 'Login gagal. Periksa NIM/NIP dan password.';
            }
        } catch (error) {
            err.textContent = 'Gagal terhubung ke server.';
        } finally {
            btn.disabled = false;
            btn.innerHTML = 'Masuk ke Dashboard <span>→</span>';
        }
    });
}

function initAdminLoginForm() {
    const form = document.getElementById('adminLoginForm');
    if (!form) return;

    form.addEventListener('submit', async (e) => {
        e.preventDefault();
        const err = document.getElementById('adminLoginError');
        const btn = document.getElementById('adminLoginButton');
        err.textContent = '';
        btn.disabled = true;
        btn.innerHTML = 'Memverifikasi Admin...';

        try {
            const res = await fetch('api.php?action=admin-login', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({
                    email: form.email.value.trim(),
                    password: form.password.value
                })
            });
            const data = await res.json();
            if (data.ok) {
                window.location.reload();
            } else {
                err.textContent = data.message || 'Login admin gagal.';
            }
        } catch (error) {
            err.textContent = 'Terjadi kesalahan sistem.';
        } finally {
            btn.disabled = false;
            btn.innerHTML = 'Masuk sebagai Admin <span>→</span>';
        }
    });
}

function initLogout() {
    const btn = document.getElementById('logoutBtn');
    if (!btn) return;
    btn.addEventListener('click', async () => {
        if (!confirm('Apakah Anda yakin ingin keluar?')) return;
        try {
            await fetch('api.php?action=logout', { method: 'POST' });
        } catch (e) {}
        window.location.reload();
    });
}

// -----------------------------------------------------
// 2. NAVIGASI HALAMAN (SPA-LIKE ROUTING) & SIDEBAR HP
// -----------------------------------------------------
function closeMobileSidebar() {
    document.getElementById('sidebar')?.classList.remove('open');
    document.getElementById('sidebarBackdrop')?.classList.remove('open');
}

function initMobileSidebar() {
    const mobileMenu = document.getElementById('mobileMenu');
    const sidebar = document.getElementById('sidebar');
    const backdrop = document.getElementById('sidebarBackdrop');

    if (mobileMenu && sidebar) {
        mobileMenu.addEventListener('click', () => {
            const isOpen = sidebar.classList.toggle('open');
            backdrop?.classList.toggle('open', isOpen);
        });
    }
    backdrop?.addEventListener('click', closeMobileSidebar);
}

function switchPage(pageId) {
    closeMobileSidebar();
    const links = document.querySelectorAll('.nav-link');
    const views = document.querySelectorAll('.page-view');
    const crumb = document.getElementById('crumb');

    views.forEach(v => v.classList.remove('active'));
    links.forEach(l => l.classList.remove('active'));

    const targetView = document.getElementById(`page-${pageId}`);
    const activeLink = document.querySelector(`.nav-link[data-page="${pageId}"]`);

    if (targetView) targetView.classList.add('active');
    if (activeLink) {
        activeLink.classList.add('active');
        if (crumb) crumb.textContent = activeLink.textContent.trim();
    }

    window.location.hash = pageId;
    window.scrollTo({ top: 0, behavior: 'smooth' });

    if (window.CURRENT_USER) {
        if (pageId === 'kuesioner-saya') loadMyKuesioner();
        if (pageId === 'isi-kuesioner') loadAvailableKuesioner();
        if (pageId === 'hasil-penilaian') loadHasilKuesionerList();
    } else if (window.CURRENT_ADMIN) {
        if (pageId === 'admin-dashboard') loadAdminDashboard();
        if (pageId === 'admin-pengajuan') loadAdminTable('menunggu');
        if (pageId === 'admin-disetujui') loadAdminTable('disetujui');
        if (pageId === 'admin-ditolak') loadAdminTable('ditolak');
        if (pageId === 'hasil-penilaian') loadHasilKuesionerList();
    }
}

function initNavigation() {
    const links = document.querySelectorAll('.nav-link');
    links.forEach(link => {
        link.addEventListener('click', (e) => {
            e.preventDefault();
            const page = link.getAttribute('data-page');
            switchPage(page);
        });
    });

    const hash = window.location.hash.replace('#', '');
    if (hash === 'profil' || hash === 'profile') {
        switchPage('profile');
    } else if (hash && document.getElementById(`page-${hash}`)) {
        switchPage(hash);
    }

    const todayEl = document.getElementById('today');
    const dateChip = document.getElementById('dateChip');
    const now = new Date();
    const formatted = now.toLocaleDateString('id-ID', { weekday: 'long', year: 'numeric', month: 'long', day: 'numeric' });
    if (todayEl) todayEl.textContent = formatted;
    if (dateChip) dateChip.textContent = formatted;
}

function initQuickActionButtons() {
    document.addEventListener('click', (e) => {
        const btn = e.target.closest('[data-go]');
        if (btn) {
            e.preventDefault();
            const targetPage = btn.getAttribute('data-go');
            switchPage(targetPage);
        }
    });
}

// -----------------------------------------------------
// 3. MODUL USER (MAHASISWA & DOSEN)
// -----------------------------------------------------
let facultyListCache = [];
let programListCache = [];

function initUserModule() {
    initCreateKuesioner();
    loadMyKuesioner();
    loadAvailableKuesioner();
    loadFacultiesAndProgramsReference();
    initProfileModule();
}

async function loadFacultiesAndProgramsReference() {
    try {
        const resF = await fetch('api.php?action=faculties');
        const dataF = await resF.json();
        if (dataF.ok && Array.isArray(dataF.data)) {
            facultyListCache = dataF.data;
            renderFakultasCheckboxes(facultyListCache);
        }

        const resP = await fetch('api.php?action=programs');
        const dataP = await resP.json();
        if (dataP.ok && Array.isArray(dataP.data)) {
            programListCache = dataP.data;
            renderProdiCheckboxes(programListCache);
        } else {
            // Fallback daftar prodi umum jika API belum memuat
            const defaultProdis = [
                { kode_prodi: 'IF', nama_prodi: 'Informatika' },
                { kode_prodi: 'MTK', nama_prodi: 'Matematika Murni' },
                { kode_prodi: 'BIO', nama_prodi: 'Biologi' },
                { kode_prodi: 'KIM', nama_prodi: 'Kimia' },
                { kode_prodi: 'FIS', nama_prodi: 'Fisika' },
                { kode_prodi: 'PAI', nama_prodi: 'Pendidikan Agama Islam' },
                { kode_prodi: 'PBA', nama_prodi: 'Pendidikan Bahasa Arab' },
                { kode_prodi: 'TBI', nama_prodi: 'Tadris Bahasa Inggris' },
                { kode_prodi: 'ES', nama_prodi: 'Ekonomi Syariah' },
                { kode_prodi: 'PBS', nama_prodi: 'Perbankan Syariah' },
                { kode_prodi: 'HKI', nama_prodi: 'Hukum Keluarga Islam' },
                { kode_prodi: 'KPI', nama_prodi: 'Komunikasi Penyiaran Islam' }
            ];
            renderProdiCheckboxes(defaultProdis);
        }
    } catch (e) {
        // Fallback prodi
        renderProdiCheckboxes([
            { kode_prodi: 'IF', nama_prodi: 'Informatika' },
            { kode_prodi: 'MTK', nama_prodi: 'Matematika Murni' },
            { kode_prodi: 'PAI', nama_prodi: 'Pendidikan Agama Islam' },
            { kode_prodi: 'ES', nama_prodi: 'Ekonomi Syariah' }
        ]);
    }
}

function renderFakultasCheckboxes(list) {
    const container = document.getElementById('fakultasCheckboxContainer');
    if (!container) return;
    if (list.length === 0) {
        container.innerHTML = '<div class="muted text-sm">Tidak ada fakultas.</div>';
        return;
    }
    container.innerHTML = list.map(f => {
        const kode = f.kode_fakultas || f.kode || f.id;
        const nama = f.nama_fakultas || f.nama;
        return `
            <label class="checkbox-card">
                <input type="checkbox" name="target_fakultas[]" value="${escapeHtml(kode)}" data-nama="${escapeHtml(nama)}">
                <span>${escapeHtml(nama)}</span>
            </label>
        `;
    }).join('');
}

function renderProdiCheckboxes(list) {
    const container = document.getElementById('prodiCheckboxContainer');
    if (!container) return;
    if (list.length === 0) {
        container.innerHTML = '<div class="muted text-sm">Tidak ada program studi.</div>';
        return;
    }
    container.innerHTML = list.map(p => {
        const kode = p.kode_prodi || p.kode || p.id;
        const nama = p.nama_prodi || p.nama || p.jurusan;
        return `
            <label class="checkbox-card">
                <input type="checkbox" name="target_prodi[]" value="${escapeHtml(kode)}" data-nama="${escapeHtml(nama)}">
                <span>${escapeHtml(nama)}</span>
            </label>
        `;
    }).join('');
}

function initCreateKuesioner() {
    const form = document.getElementById('createKuesionerForm');
    const sasaranSelect = document.getElementById('kSasaranTipe');
    const fakultasGroup = document.getElementById('groupFakultasSelect');
    const prodiGroup = document.getElementById('groupProdiSelect');
    const btnAddQ = document.getElementById('btnAddPertanyaan');
    const qContainer = document.getElementById('pertanyaanContainer');

    if (!form) return;

    sasaranSelect.addEventListener('change', () => {
        const val = sasaranSelect.value;
        if (val === 'prodi') {
            prodiGroup.style.display = 'block';
            fakultasGroup.style.display = 'none';
        } else if (val === 'fakultas') {
            prodiGroup.style.display = 'none';
            fakultasGroup.style.display = 'block';
        } else {
            prodiGroup.style.display = 'none';
            fakultasGroup.style.display = 'none';
        }
    });

    let qCount = 0;
    const addPertanyaanInput = (value = '', tipe = 'skala') => {
        qCount++;
        const div = document.createElement('div');
        div.className = 'pertanyaan-item';
        div.innerHTML = `
            <span class="q-num">Q${qCount}.</span>
            <input type="text" name="pertanyaan_teks[]" placeholder="Tuliskan pertanyaan survei / fasilitas..." value="${escapeHtml(value)}" required style="flex:2;">
            <select name="pertanyaan_tipe[]" style="width:170px;padding:8px 12px;border:1.5px solid var(--border);border-radius:8px;font-weight:600;font-size:0.85rem;">
                <option value="skala" ${tipe === 'skala' ? 'selected' : ''}>★ Skala Kepuasan</option>
                <option value="esai" ${tipe === 'esai' ? 'selected' : ''}>✍ Jawaban Esai</option>
            </select>
            <button type="button" class="btn-remove-q" title="Hapus pertanyaan">✕</button>
        `;
        div.querySelector('.btn-remove-q').addEventListener('click', () => {
            div.remove();
            renumberQuestions();
        });
        qContainer.appendChild(div);
    };

    const renumberQuestions = () => {
        const items = qContainer.querySelectorAll('.pertanyaan-item');
        qCount = 0;
        items.forEach(it => {
            qCount++;
            it.querySelector('.q-num').textContent = `Q${qCount}.`;
        });
    };

    const resetToDefaultQuestions = () => {
        qContainer.innerHTML = '';
        qCount = 0;
        addPertanyaanInput('Bagaimana kepuasan Anda terhadap kondisi fasilitas laboratorium & kelas?', 'skala');
        addPertanyaanInput('Seberapa memuaskan sarana penunjang perkuliahan (proyektor, Wi-Fi, AC)?', 'skala');
        addPertanyaanInput('Tuliskan kritik, kendala, atau saran perbaikan yang Anda harapkan (Esai)', 'esai');
        sasaranSelect.dispatchEvent(new Event('change'));
    };

    btnAddQ.addEventListener('click', () => addPertanyaanInput());

    // Pertanyaan default: kombinasi skala kepuasan dan esai kritik/saran
    resetToDefaultQuestions();

    // Submit form kuesioner
    form.addEventListener('submit', async (e) => {
        e.preventDefault();
        const editId = document.getElementById('editKuesionerId').value;
        const submitBtn = document.getElementById('btnSubmitKuesioner');
        
        const teksInputs = form.querySelectorAll('input[name="pertanyaan_teks[]"]');
        const tipeSelects = form.querySelectorAll('select[name="pertanyaan_tipe[]"]');

        const pertanyaan = [];
        teksInputs.forEach((inp, idx) => {
            const val = inp.value.trim();
            const tipe = tipeSelects[idx] ? tipeSelects[idx].value : 'skala';
            if (val !== '') {
                pertanyaan.push({ teks: val, tipe: tipe });
            }
        });

        if (pertanyaan.length === 0) {
            showToast('Minimal masukkan satu pertanyaan kuesioner.', 'error');
            return;
        }

        const sasaranTipe = sasaranSelect.value;
        let sasaranNama = '';
        let sasaranKode = '';

        if (sasaranTipe === 'prodi') {
            const checkedProdi = form.querySelectorAll('input[name="target_prodi[]"]:checked');
            if (checkedProdi.length === 0) {
                showToast('Silakan centang minimal satu Program Studi sasaran.', 'error');
                return;
            }
            const kodes = [];
            const namas = [];
            checkedProdi.forEach(cb => {
                kodes.push(cb.value);
                namas.push(cb.getAttribute('data-nama'));
            });
            sasaranKode = kodes.join(', ');
            sasaranNama = namas.join(', ');
        } else if (sasaranTipe === 'fakultas') {
            const checkedFak = form.querySelectorAll('input[name="target_fakultas[]"]:checked');
            if (checkedFak.length === 0) {
                showToast('Silakan centang minimal satu Fakultas sasaran.', 'error');
                return;
            }
            const kodes = [];
            const namas = [];
            checkedFak.forEach(cb => {
                kodes.push(cb.value);
                namas.push(cb.getAttribute('data-nama'));
            });
            sasaranKode = kodes.join(', ');
            sasaranNama = namas.join(', ');
        } else {
            sasaranKode = 'UINSSC';
            sasaranNama = 'UIN Siber Syekh Nurjati Cirebon';
        }

        const payload = {
            id: editId ? parseInt(editId) : undefined,
            judul: document.getElementById('kJudul').value.trim(),
            deskripsi: document.getElementById('kDeskripsi').value.trim(),
            sasaran_tipe: sasaranTipe,
            sasaran_kode: sasaranKode,
            sasaran_nama: sasaranNama,
            responden_role: document.getElementById('kRespondenRole').value,
            is_anonymous: document.getElementById('kIsAnonymous').checked ? 1 : 0,
            pertanyaan: pertanyaan
        };

        const action = editId ? 'update-kuesioner' : 'create-kuesioner';
        submitBtn.disabled = true;
        submitBtn.textContent = 'Menyimpan...';

        try {
            const res = await fetch(`api.php?action=${action}`, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify(payload)
            });
            const data = await res.json();
            if (data.ok) {
                showToast(data.message, 'success');
                form.reset();
                document.getElementById('editKuesionerId').value = '';
                document.getElementById('btnCancelEdit').style.display = 'none';
                document.getElementById('formKuesionerTitle').textContent = 'Buat Kuesioner Baru';
                resetToDefaultQuestions();
                switchPage('kuesioner-saya');
            } else {
                showToast(data.message || 'Gagal menyimpan kuesioner.', 'error');
            }
        } catch (error) {
            showToast('Terjadi kesalahan jaringan.', 'error');
        } finally {
            submitBtn.disabled = false;
            submitBtn.innerHTML = document.getElementById('editKuesionerId').value
                ? 'Kirim Ulang ke Admin <span>→</span>'
                : 'Kirim ke Admin untuk Disetujui <span>→</span>';
        }
    });

    document.getElementById('btnCancelEdit').addEventListener('click', () => {
        form.reset();
        document.getElementById('editKuesionerId').value = '';
        document.getElementById('btnCancelEdit').style.display = 'none';
        document.getElementById('formKuesionerTitle').textContent = 'Buat Kuesioner Baru';
        document.getElementById('btnSubmitKuesioner').innerHTML = 'Kirim ke Admin untuk Disetujui <span>→</span>';
        resetToDefaultQuestions();
        switchPage('kuesioner-saya');
    });
}

async function loadMyKuesioner() {
    const tbody = document.getElementById('myKuesionerBody');
    const badgeCount = document.getElementById('badgeMyCount');
    if (!tbody) return;

    try {
        const res = await fetch('api.php?action=my-kuesioner');
        const data = await res.json();
        if (data.ok && Array.isArray(data.data)) {
            if (badgeCount) badgeCount.textContent = `${data.data.length} Kuesioner`;
            if (data.data.length === 0) {
                tbody.innerHTML = '<tr><td colspan="6" class="empty-state">Anda belum membuat kuesioner. Klik tombol Buat Kuesioner Baru untuk memulai.</td></tr>';
                return;
            }

            tbody.innerHTML = data.data.map(k => {
                let statusBadge = '';
                let rejectBox = '';
                let actionBtn = '';

                if (k.status === 'menunggu') {
                    statusBadge = '<span class="status-badge status-menunggu">⏳ Menunggu Persetujuan</span>';
                    actionBtn = '<span class="muted text-sm">Sedang diperiksa</span>';
                } else if (k.status === 'disetujui') {
                    statusBadge = '<span class="status-badge status-disetujui">✓ Disetujui</span>';
                    actionBtn = `<button class="btn-primary btn-sm" onclick="viewHasilDetail(${k.id})">Lihat Hasil 📊</button>`;
                } else if (k.status === 'ditolak') {
                    statusBadge = '<span class="status-badge status-ditolak">✕ Tidak Disetujui</span>';
                    rejectBox = `
                        <div class="reject-reason-box mt-2">
                            <b>Alasan Admin:</b> ${escapeHtml(k.alasan_penolakan || 'Tidak ada catatan alasan.')}
                        </div>
                    `;
                    actionBtn = `<button class="btn-action btn-sm" onclick="editAndResubmit(${k.id})">Edit & Ajukan Ulang ✎</button>`;
                }

                return `
                    <tr>
                        <td>
                            <div style="display:flex;align-items:center;gap:6px;margin-bottom:2px;">
                                <b>${escapeHtml(k.judul)}</b>
                                ${parseInt(k.is_anonymous) === 1 ? '<span class="badge-anonymous" title="Identitas responden dirahasiakan">🔒 Anonim</span>' : '<span class="badge-public" title="Nama & NIM responden ditampilkan">👤 Terbuka</span>'}
                            </div>
                            <div class="muted text-xs">${escapeHtml(k.deskripsi || '-')}</div>
                            ${rejectBox}
                        </td>
                        <td><span class="badge">${k.sasaran_tipe.toUpperCase()}</span> ${escapeHtml(k.sasaran_nama)}</td>
                        <td>${escapeHtml(k.responden_role)}</td>
                        <td>${statusBadge}</td>
                        <td><b>${k.total_responden}</b> responden</td>
                        <td>${actionBtn}</td>
                    </tr>
                `;
            }).join('');
        }
    } catch (e) {
        tbody.innerHTML = '<tr><td colspan="6" class="empty-state text-danger">Gagal memuat kuesioner Anda.</td></tr>';
    }
}

window.editAndResubmit = async function(id) {
    try {
        const res = await fetch(`api.php?action=detail-kuesioner&id=${id}`);
        const data = await res.json();
        if (data.ok && data.kuesioner) {
            const k = data.kuesioner;
            const qList = data.pertanyaan || [];

            document.getElementById('editKuesionerId').value = k.id;
            document.getElementById('kJudul').value = k.judul;
            document.getElementById('kDeskripsi').value = k.deskripsi || '';
            document.getElementById('kSasaranTipe').value = k.sasaran_tipe;
            document.getElementById('kRespondenRole').value = k.responden_role;
            document.getElementById('kIsAnonymous').checked = parseInt(k.is_anonymous) === 1;

            const fGroup = document.getElementById('groupFakultasSelect');
            const pGroup = document.getElementById('groupProdiSelect');
            if (k.sasaran_tipe === 'fakultas') {
                fGroup.style.display = 'block';
                pGroup.style.display = 'none';
                const selectedFak = (k.sasaran_kode || '').split(',').map(s => s.trim());
                document.querySelectorAll('input[name="target_fakultas[]"]').forEach(cb => {
                    cb.checked = selectedFak.includes(cb.value);
                });
            } else if (k.sasaran_tipe === 'prodi') {
                fGroup.style.display = 'none';
                pGroup.style.display = 'block';
                const selectedProdi = (k.sasaran_kode || '').split(',').map(s => s.trim());
                document.querySelectorAll('input[name="target_prodi[]"]').forEach(cb => {
                    cb.checked = selectedProdi.includes(cb.value);
                });
            } else {
                fGroup.style.display = 'none';
                pGroup.style.display = 'none';
            }

            const qContainer = document.getElementById('pertanyaanContainer');
            qContainer.innerHTML = '';
            qList.forEach(q => {
                const tipe = q.tipe_pertanyaan || 'skala';
                const div = document.createElement('div');
                div.className = 'pertanyaan-item';
                div.innerHTML = `
                    <span class="q-num">Q.</span>
                    <input type="text" name="pertanyaan_teks[]" value="${escapeHtml(q.teks_pertanyaan)}" required style="flex:2;">
                    <select name="pertanyaan_tipe[]" style="width:170px;padding:8px 12px;border:1.5px solid var(--border);border-radius:8px;font-weight:600;font-size:0.85rem;">
                        <option value="skala" ${tipe === 'skala' ? 'selected' : ''}>★ Skala Kepuasan</option>
                        <option value="esai" ${tipe === 'esai' ? 'selected' : ''}>✍ Jawaban Esai</option>
                    </select>
                    <button type="button" class="btn-remove-q">✕</button>
                `;
                div.querySelector('.btn-remove-q').addEventListener('click', () => div.remove());
                qContainer.appendChild(div);
            });

            document.getElementById('formKuesionerTitle').textContent = `Perbaiki Kuesioner (ID #${k.id})`;
            document.getElementById('btnSubmitKuesioner').textContent = 'Kirim Ulang ke Admin →';
            document.getElementById('btnCancelEdit').style.display = 'inline-block';

            switchPage('buat-kuesioner');
            showToast('Formulir kuesioner telah dimuat. Silakan sesuaikan dengan alasan penolakan admin.', 'info');
        }
    } catch (e) {
        showToast('Gagal memuat data kuesioner untuk diedit.', 'error');
    }
};

async function loadAvailableKuesioner() {
    const container = document.getElementById('availableKuesionerList');
    const badgeCount = document.getElementById('badgeAvailableCount');
    if (!container) return;

    try {
        const res = await fetch('api.php?action=available-kuesioner');
        const data = await res.json();
        if (data.ok && Array.isArray(data.data)) {
            if (badgeCount) badgeCount.textContent = `${data.data.length} Aktif`;
            if (data.data.length === 0) {
                container.innerHTML = '<div class="empty-state">Belum ada kuesioner aktif yang ditujukan untuk jurusan, fakultas, atau universitas Anda.</div>';
                return;
            }

            container.innerHTML = data.data.map(k => {
                const actionBtn = k.sudah_mengisi 
                    ? '<button class="btn-secondary full" disabled>✓ Anda Sudah Mengisi</button>'
                    : `<button class="btn-primary full" onclick="openIsiKuesionerModal(${k.id})">Mulai Menilai →</button>`;

                return `
                    <div class="kuesioner-item-card">
                        <div>
                            <div class="kuesioner-meta">
                                <span class="badge">${k.sasaran_tipe.toUpperCase()}</span>
                                <span>• ${escapeHtml(k.sasaran_nama)}</span>
                            </div>
                            <h3>${escapeHtml(k.judul)}</h3>
                            <p>${escapeHtml(k.deskripsi || 'Tidak ada deskripsi.')}</p>
                            <div class="muted text-xs mb-3">Dibuat oleh: <b>${escapeHtml(k.pembuat_nama)}</b> (${k.total_pertanyaan} Pertanyaan)</div>
                        </div>
                        ${actionBtn}
                    </div>
                `;
            }).join('');
        }
    } catch (e) {
        container.innerHTML = '<div class="empty-state text-danger">Gagal memuat kuesioner.</div>';
    }
}

// Buka Modal Pengisian Kuesioner (Mendukung Skala Kepuasan 1-5 dan Esai)
window.openIsiKuesionerModal = async function(id) {
    const modal = document.getElementById('isiKuesionerModal');
    const qContainer = document.getElementById('modalPertanyaanContainer');
    const toggleAnonResponden = document.getElementById('respondenIsAnonymous');
    if (toggleAnonResponden) toggleAnonResponden.checked = false;

    try {
        const res = await fetch(`api.php?action=detail-kuesioner&id=${id}`);
        const data = await res.json();
        if (data.ok && data.kuesioner) {
            const k = data.kuesioner;
            const qList = data.pertanyaan || [];

            document.getElementById('modalKuesionerId').value = k.id;
            document.getElementById('modalJudulKuesioner').textContent = k.judul;
            document.getElementById('modalDeskripsiKuesioner').textContent = k.deskripsi || 'Silakan beri tanggapan atau penilaian pada setiap poin di bawah ini.';

            qContainer.innerHTML = qList.map((q, idx) => {
                const isEsai = q.tipe_pertanyaan === 'esai';

                if (isEsai) {
                    return `
                        <div class="likert-question">
                            <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:8px;">
                                <p style="margin-bottom:0;">${idx + 1}. ${escapeHtml(q.teks_pertanyaan)}</p>
                                <span class="q-type-badge q-type-esai">Esai</span>
                            </div>
                            <textarea name="jawaban_esai_${q.id}" rows="3" placeholder="Tuliskan jawaban, keluhan, atau saran Anda..." required style="width:100%;padding:10px 14px;border:1.5px solid var(--border);border-radius:10px;"></textarea>
                        </div>
                    `;
                }

                return `
                    <div class="likert-question">
                        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:8px;">
                            <p style="margin-bottom:0;">${idx + 1}. ${escapeHtml(q.teks_pertanyaan)}</p>
                            <span class="q-type-badge q-type-skala">Skala Kepuasan</span>
                        </div>
                        <div class="likert-options">
                            <label class="likert-option">
                                <input type="radio" name="jawaban_skala_${q.id}" value="1" required>
                                <span>1<br>Sangat Tidak Puas</span>
                            </label>
                            <label class="likert-option">
                                <input type="radio" name="jawaban_skala_${q.id}" value="2" required>
                                <span>2<br>Tidak Puas</span>
                            </label>
                            <label class="likert-option">
                                <input type="radio" name="jawaban_skala_${q.id}" value="3" required>
                                <span>3<br>Cukup Puas</span>
                            </label>
                            <label class="likert-option">
                                <input type="radio" name="jawaban_skala_${q.id}" value="4" required>
                                <span>4<br>Puas</span>
                            </label>
                            <label class="likert-option">
                                <input type="radio" name="jawaban_skala_${q.id}" value="5" required>
                                <span>5<br>Sangat Puas</span>
                            </label>
                        </div>
                    </div>
                `;
            }).join('');

            modal.style.display = 'flex';
        }
    } catch (e) {
        showToast('Gagal memuat formulir pertanyaan.', 'error');
    }
};

document.getElementById('btnCloseIsiModal')?.addEventListener('click', () => {
    document.getElementById('isiKuesionerModal').style.display = 'none';
});
document.getElementById('btnCancelSubmitJawaban')?.addEventListener('click', () => {
    document.getElementById('isiKuesionerModal').style.display = 'none';
});

// Submit Jawaban Penilaian (Skala & Esai)
document.getElementById('formSubmitJawaban')?.addEventListener('submit', async (e) => {
    e.preventDefault();
    const kuesionerId = parseInt(document.getElementById('modalKuesionerId').value);
    const form = e.target;
    const submitBtn = document.getElementById('btnKirimJawaban');

    const answers = [];

    // Kumpulkan jawaban skala (radio)
    const radios = form.querySelectorAll('input[type="radio"]:checked');
    radios.forEach(r => {
        const qid = parseInt(r.name.replace('jawaban_skala_', ''));
        answers.push({ pertanyaan_id: qid, nilai: parseInt(r.value), teks_jawaban: null });
    });

    // Kumpulkan jawaban esai (textarea)
    const textareas = form.querySelectorAll('textarea[name^="jawaban_esai_"]');
    textareas.forEach(t => {
        const qid = parseInt(t.name.replace('jawaban_esai_', ''));
        answers.push({ pertanyaan_id: qid, nilai: null, teks_jawaban: t.value.trim() });
    });

    const isAnon = document.getElementById('respondenIsAnonymous')?.checked ? 1 : 0;

    submitBtn.disabled = true;
    submitBtn.textContent = 'Menyimpan Penilaian...';

    try {
        const res = await fetch('api.php?action=submit-kuesioner', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ kuesioner_id: kuesionerId, is_anonymous: isAnon, answers: answers })
        });
        const data = await res.json();
        if (data.ok) {
            showToast(data.message, 'success');
            document.getElementById('isiKuesionerModal').style.display = 'none';
            loadAvailableKuesioner();
        } else {
            showToast(data.message || 'Gagal menyimpan penilaian.', 'error');
        }
    } catch (err) {
        showToast('Terjadi kesalahan jaringan.', 'error');
    } finally {
        submitBtn.disabled = false;
        submitBtn.innerHTML = 'Kirim Penilaian <span>✓</span>';
    }
});

// -----------------------------------------------------
// 4. MODUL ADMIN
// -----------------------------------------------------
function initAdminModule() {
    loadAdminDashboard();
    initAdminModals();
}

async function loadAdminDashboard() {
    try {
        const res = await fetch('api.php?action=admin-summary');
        const data = await res.json();
        if (data.ok && data.stats) {
            document.getElementById('adminCountMenunggu').textContent = data.stats.menunggu;
            document.getElementById('adminCountDisetujui').textContent = data.stats.disetujui;
            document.getElementById('adminCountDitolak').textContent = data.stats.ditolak;
            document.getElementById('adminCountResponden').textContent = data.stats.total_responden;
        }
        loadAdminTable('menunggu', 'adminRecentMenungguBody');
    } catch (e) {}
}

async function loadAdminTable(status, targetBodyId = null) {
    let bodyId = targetBodyId;
    if (!bodyId) {
        if (status === 'menunggu') bodyId = 'adminTablePengajuan';
        else if (status === 'disetujui') bodyId = 'adminTableDisetujui';
        else if (status === 'ditolak') bodyId = 'adminTableDitolak';
    }
    const tbody = document.getElementById(bodyId);
    if (!tbody) return;

    try {
        const res = await fetch(`api.php?action=admin-kuesioner-list&status=${status}`);
        const data = await res.json();
        if (data.ok && Array.isArray(data.data)) {
            if (data.data.length === 0) {
                tbody.innerHTML = '<tr><td colspan="6" class="empty-state">Tidak ada kuesioner pada kategori ini.</td></tr>';
                return;
            }

            tbody.innerHTML = data.data.map(k => {
                if (status === 'menunggu') {
                    return `
                        <tr>
                            <td>
                                <b>${escapeHtml(k.judul)}</b>
                                <div class="muted text-xs">Oleh: ${escapeHtml(k.pembuat_nama)} (${k.pembuat_role})</div>
                            </td>
                            <td><span class="badge">${k.sasaran_tipe.toUpperCase()}</span> ${escapeHtml(k.sasaran_nama)}</td>
                            <td>${escapeHtml(k.responden_role)}</td>
                            <td>
                                <button class="btn-secondary btn-sm" onclick="reviewPertanyaanAdmin(${k.id})">${k.total_pertanyaan} Pertanyaan 🔍</button>
                            </td>
                            <td>${k.created_at ? k.created_at.substring(0, 10) : '-'}</td>
                            <td>
                                <button class="btn-action btn-sm" style="background:#16a34a;color:#fff;" onclick="approveKuesioner(${k.id})">ACC ✓</button>
                                <button class="btn-danger btn-sm" onclick="openRejectModal(${k.id})">Tolak ✕</button>
                            </td>
                        </tr>
                    `;
                } else if (status === 'disetujui') {
                    return `
                        <tr>
                            <td><b>${escapeHtml(k.judul)}</b></td>
                            <td>${escapeHtml(k.pembuat_nama)} (${k.pembuat_role})</td>
                            <td><span class="badge">${k.sasaran_tipe.toUpperCase()}</span> ${escapeHtml(k.sasaran_nama)}</td>
                            <td><b>${k.total_responden}</b> responden</td>
                            <td>
                                <button class="btn-primary btn-sm" onclick="viewHasilDetail(${k.id})">Lihat Hasil 📊</button>
                            </td>
                        </tr>
                    `;
                } else {
                    return `
                        <tr>
                            <td><b>${escapeHtml(k.judul)}</b></td>
                            <td>${escapeHtml(k.pembuat_nama)}</td>
                            <td>
                                <div class="reject-reason-box">${escapeHtml(k.alasan_penolakan || '-')}</div>
                            </td>
                            <td>${k.updated_at ? k.updated_at.substring(0, 10) : '-'}</td>
                        </tr>
                    `;
                }
            }).join('');
        }
    } catch (e) {
        tbody.innerHTML = '<tr><td colspan="6" class="empty-state text-danger">Gagal memuat data moderasi admin.</td></tr>';
    }
}

window.approveKuesioner = async function(id) {
    if (!confirm('Apakah Anda yakin ingin menyetujui (ACC) kuesioner ini agar langsung tayang?')) return;
    try {
        const res = await fetch('api.php?action=admin-approve', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ kuesioner_id: id })
        });
        const data = await res.json();
        if (data.ok) {
            showToast(data.message, 'success');
            loadAdminDashboard();
            loadAdminTable('menunggu');
        } else {
            showToast(data.message || 'Gagal menyetujui.', 'error');
        }
    } catch (e) {
        showToast('Terjadi kesalahan jaringan.', 'error');
    }
};

function initAdminModals() {
    const modal = document.getElementById('modalRejectAdmin');
    const form = document.getElementById('formRejectAdmin');
    const closeBtn = document.getElementById('btnCloseRejectModal');
    const cancelBtn = document.getElementById('btnCancelReject');

    if (!modal || !form) return;

    window.openRejectModal = function(id) {
        document.getElementById('rejectKuesionerId').value = id;
        document.getElementById('rejectAlasan').value = '';
        modal.style.display = 'flex';
    };

    closeBtn.addEventListener('click', () => modal.style.display = 'none');
    cancelBtn.addEventListener('click', () => modal.style.display = 'none');

    form.addEventListener('submit', async (e) => {
        e.preventDefault();
        const id = parseInt(document.getElementById('rejectKuesionerId').value);
        const alasan = document.getElementById('rejectAlasan').value.trim();

        if (!alasan) {
            showToast('Alasan penolakan wajib diisi.', 'error');
            return;
        }

        try {
            const res = await fetch('api.php?action=admin-reject', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ kuesioner_id: id, alasan: alasan })
            });
            const data = await res.json();
            if (data.ok) {
                showToast(data.message, 'success');
                modal.style.display = 'none';
                loadAdminDashboard();
                loadAdminTable('menunggu');
            } else {
                showToast(data.message || 'Gagal menolak.', 'error');
            }
        } catch (err) {
            showToast('Gagal terhubung ke server.', 'error');
        }
    });

    const reviewModal = document.getElementById('modalDetailPertanyaan');
    document.getElementById('btnCloseReviewModal')?.addEventListener('click', () => reviewModal.style.display = 'none');
    document.getElementById('btnCloseReviewModalBtn')?.addEventListener('click', () => reviewModal.style.display = 'none');

    window.reviewPertanyaanAdmin = async function(id) {
        try {
            const res = await fetch(`api.php?action=detail-kuesioner&id=${id}`);
            const data = await res.json();
            if (data.ok && data.kuesioner) {
                document.getElementById('modalReviewJudul').textContent = data.kuesioner.judul;
                document.getElementById('modalReviewPembuat').textContent = `Dibuat oleh: ${data.kuesioner.pembuat_nama} (${data.kuesioner.pembuat_role}) • Sasaran: ${data.kuesioner.sasaran_nama}`;
                
                const content = document.getElementById('modalReviewContent');
                content.innerHTML = (data.pertanyaan || []).map((q, idx) => {
                    const isEsai = q.tipe_pertanyaan === 'esai';
                    return `
                        <div class="likert-question">
                            <div style="display:flex;justify-content:space-between;align-items:center;">
                                <p style="margin-bottom:4px;">${idx + 1}. ${escapeHtml(q.teks_pertanyaan)}</p>
                                <span class="q-type-badge ${isEsai ? 'q-type-esai' : 'q-type-skala'}">${isEsai ? 'Esai' : 'Skala Kepuasan'}</span>
                            </div>
                            <span class="muted text-xs">${isEsai ? 'Bentuk respon: Teks Uraian / Kritik Saran' : 'Bentuk respon: Skala Kepuasan 1 (Sangat Tidak Puas) s.d. 5 (Sangat Puas)'}</span>
                        </div>
                    `;
                }).join('');

                reviewModal.style.display = 'flex';
            }
        } catch (e) {
            showToast('Gagal memuat detail kuesioner.', 'error');
        }
    };
}

// -----------------------------------------------------
// 5. MODUL HASIL & INDEKS KEPUASAN (PEMBUAT & ADMIN ONLY)
// -----------------------------------------------------
async function loadHasilKuesionerList() {
    const selectorContainer = document.getElementById('hasilSelectorContainer');
    const select = document.getElementById('selectKuesionerHasil');
    if (!select) return;

    const endpoint = window.IS_ADMIN ? 'api.php?action=admin-kuesioner-list&status=disetujui' : 'api.php?action=my-kuesioner';

    try {
        const res = await fetch(endpoint);
        const data = await res.json();
        if (data.ok && Array.isArray(data.data)) {
            const approvedOnly = data.data.filter(k => k.status === 'disetujui');
            if (approvedOnly.length > 0) {
                selectorContainer.style.display = 'block';
                select.innerHTML = '<option value="">-- Pilih Kuesioner untuk Melihat Rekapitulasi --</option>' +
                    approvedOnly.map(k => `<option value="${k.id}">${escapeHtml(k.judul)} (${k.total_responden} Responden)</option>`).join('');
                
                select.onchange = () => {
                    if (select.value) viewHasilDetail(select.value);
                };
            }
        }
    } catch (e) {}
}

window.viewHasilDetail = async function(id) {
    switchPage('hasil-penilaian');
    const detailContainer = document.getElementById('hasilDetailContainer');
    const emptyState = document.getElementById('hasilEmptyState');

    try {
        const res = await fetch(`api.php?action=kuesioner-results&id=${id}`);
        const data = await res.json();
        if (data.ok) {
            emptyState.style.display = 'none';
            detailContainer.style.display = 'block';

            document.getElementById('hasilTotalResponden').textContent = data.total_responden;
            document.getElementById('hasilSkorRata').textContent = `${data.skor_rata_rata} / 5.00`;
            document.getElementById('hasilPersentase').textContent = `${data.persentase_kepuasan}%`;

            document.getElementById('hasilKuesionerJudul').textContent = data.kuesioner.judul;
            const anonBadge = parseInt(data.kuesioner.is_anonymous) === 1 ? ' • 🔒 Mode Anonim (Nama Responden Dirahasiakan)' : ' • 👤 Mode Terbuka (Identitas Responden Ditampilkan)';
            document.getElementById('hasilKuesionerMeta').textContent = `Sasaran: ${data.kuesioner.sasaran_nama} • Dibuat oleh: ${data.kuesioner.pembuat_nama} (${data.kuesioner.pembuat_role})${anonBadge}`;

            const qListContainer = document.getElementById('hasilPertanyaanList');
            qListContainer.innerHTML = (data.pertanyaan_stats || []).map((q, idx) => {
                const isEsai = q.tipe_pertanyaan === 'esai';

                if (isEsai) {
                    const esaiAnswers = q.jawaban_esai || [];
                    return `
                        <div class="content-card mt-3">
                            <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:10px;">
                                <p style="font-weight:700;margin-bottom:0;">${idx + 1}. ${escapeHtml(q.teks_pertanyaan)}</p>
                                <span class="q-type-badge q-type-esai">Esai (${esaiAnswers.length} Jawaban)</span>
                            </div>
                            <div style="max-height:260px;overflow-y:auto;display:flex;flex-direction:column;gap:10px;">
                                ${esaiAnswers.length > 0 ? esaiAnswers.map(ans => `
                                    <div class="essay-answer-box">
                                        <div style="font-size:0.95rem;line-height:1.5;">"${escapeHtml(ans.teks_jawaban)}"</div>
                                        <div style="display:flex;justify-content:space-between;align-items:center;margin-top:8px;font-size:0.78rem;color:var(--muted);border-top:1px dashed #e2e8f0;padding-top:6px;">
                                            <span>
                                                ${ans.is_anonymous ? '🔒 <b>Anonim</b>' : `👤 <b>${escapeHtml(ans.nama)}</b> (${escapeHtml(ans.nim)})`}
                                            </span>
                                            <span>${ans.dikirim_pada}</span>
                                        </div>
                                    </div>
                                `).join('') : '<div class="muted text-sm">Belum ada jawaban esai yang masuk.</div>'}
                            </div>
                        </div>
                    `;
                }

                return `
                    <div class="content-card mt-3">
                        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:10px;">
                            <p style="font-weight:700;margin-bottom:0;">${idx + 1}. ${escapeHtml(q.teks_pertanyaan)}</p>
                            <span class="q-type-badge q-type-skala">Skala Kepuasan</span>
                        </div>
                        <div style="display:flex;justify-content:space-between;margin-bottom:8px;font-size:0.88rem;">
                            <span>Rata-rata Skor: <b>${parseFloat(q.rata_rata).toFixed(2)} / 5.00</b></span>
                            <span class="muted">${q.total_jawaban} penilaian</span>
                        </div>
                        <div class="likert-breakdown-grid">
                            <div class="likert-stat-cell l-1">Sangat Tidak Puas: <b>${q.bintang_1}</b></div>
                            <div class="likert-stat-cell l-2">Tidak Puas: <b>${q.bintang_2}</b></div>
                            <div class="likert-stat-cell l-3">Cukup Puas: <b>${q.bintang_3}</b></div>
                            <div class="likert-stat-cell l-4">Puas: <b>${q.bintang_4}</b></div>
                            <div class="likert-stat-cell l-5">Sangat Puas: <b>${q.bintang_5}</b></div>
                        </div>
                    </div>
                `;
            }).join('');

            window.scrollTo({ top: 0, behavior: 'smooth' });
        } else {
            showToast(data.message || 'Gagal memuat hasil kuesioner.', 'error');
        }
    } catch (e) {
        showToast('Terjadi kesalahan memuat data hasil.', 'error');
    }
};

function escapeHtml(text) {
    if (!text) return '';
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
}

// -----------------------------------------------------
// 5. MODUL PROFIL & UPLOAD FOTO AVATAR
// -----------------------------------------------------
function initProfileModule() {
    // Navigasi Tabs di Halaman Profil (Ringkasan vs Edit)
    const tabBtns = document.querySelectorAll('.profile-tab-btn');
    tabBtns.forEach(btn => {
        btn.addEventListener('click', () => {
            tabBtns.forEach(b => b.classList.remove('active'));
            btn.classList.add('active');
            const target = btn.getAttribute('data-ptab');
            document.querySelectorAll('.profile-tab-content').forEach(c => c.classList.remove('active'));
            const targetEl = document.getElementById(`ptab-${target}`);
            if (targetEl) targetEl.classList.add('active');
        });
    });

    // Tombol Pilih Foto di Tab Edit
    const btnChoose = document.getElementById('btnChoosePhoto');
    const avatarInput = document.getElementById('avatarFileInput');
    if (btnChoose && avatarInput) {
        btnChoose.addEventListener('click', () => {
            avatarInput.click();
        });
    }

    // Input file upload trigger
    if (avatarInput) {
        avatarInput.addEventListener('change', async (e) => {
            const file = e.target.files && e.target.files[0];
            if (!file) return;

            // Validasi ukuran client-side
            if (file.size > 2 * 1024 * 1024) {
                showToast('Ukuran file foto maksimal 2 MB.', 'error');
                avatarInput.value = '';
                return;
            }

            // Validasi tipe
            const allowed = ['image/jpeg', 'image/png', 'image/webp'];
            if (!allowed.includes(file.type)) {
                showToast('Format foto harus JPG, PNG, atau WEBP.', 'error');
                avatarInput.value = '';
                return;
            }

            const notice = document.getElementById('photoFilenameNotice');
            if (notice) notice.textContent = `Mengunggah: ${file.name}...`;

            const progress = document.getElementById('avatarUploadProgress');
            if (progress) progress.style.display = 'inline-flex';

            const formData = new FormData();
            formData.append('avatar', file);

            try {
                const res = await fetch('api.php?action=upload-avatar', {
                    method: 'POST',
                    body: formData
                });
                const data = await res.json();

                if (data.ok) {
                    showToast(data.message || 'Foto profil berhasil diperbarui!', 'success');
                    if (notice) notice.textContent = `Tersimpan: ${file.name}`;
                    // Update tampilan avatar di header & profil
                    updateAvatarDisplays(data.avatar_url, data.user ? data.user.nama : null);
                    if (data.user) {
                        window.CURRENT_USER = data.user;
                    }
                } else {
                    showToast(data.message || 'Gagal mengunggah foto profil.', 'error');
                    if (notice) notice.textContent = '';
                }
            } catch (err) {
                showToast('Terjadi kesalahan saat mengunggah foto.', 'error');
                if (notice) notice.textContent = '';
            } finally {
                if (progress) progress.style.display = 'none';
                avatarInput.value = '';
            }
        });
    }

    // Form Edit Informasi Profil
    const formEdit = document.getElementById('formEditProfile');
    if (formEdit) {
        formEdit.addEventListener('submit', async (e) => {
            e.preventDefault();
            const btnSimpan = document.getElementById('btnSimpanProfile');
            if (btnSimpan) {
                btnSimpan.disabled = true;
                btnSimpan.innerHTML = 'Menyimpan...';
            }

            const nama = (document.getElementById('editNama')?.value || '').trim();
            const email = (document.getElementById('editEmail')?.value || '').trim();

            try {
                const res = await fetch('api.php?action=update-profile', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ nama, email })
                });
                const data = await res.json();

                if (data.ok && data.user) {
                    window.CURRENT_USER = data.user;
                    showToast(data.message || 'Informasi profil berhasil diperbarui!', 'success');

                    // Update UI teks profil
                    const pNama = document.getElementById('profileNamaDisplay');
                    if (pNama) pNama.textContent = data.user.nama;
                    const pTileEmail = document.getElementById('profileTileEmail');
                    if (pTileEmail) pTileEmail.textContent = data.user.email || '—';
                    const topUserName = document.getElementById('topUserName');
                    if (topUserName) topUserName.textContent = data.user.nama;

                    // Update inisial avatar
                    updateAvatarDisplays(data.avatar_url || data.user.avatar_url, data.user.nama);

                    // Pindah ke tab ringkasan
                    const tabRingkasan = document.querySelector('[data-ptab="ringkasan"]');
                    if (tabRingkasan) tabRingkasan.click();
                } else {
                    showToast(data.message || 'Gagal memperbarui profil.', 'error');
                }
            } catch (err) {
                showToast('Terjadi kesalahan memperbarui profil.', 'error');
            } finally {
                if (btnSimpan) {
                    btnSimpan.disabled = false;
                    btnSimpan.innerHTML = 'Simpan Perubahan <span>✓</span>';
                }
            }
        });
    }

    // Reset Form Edit
    const btnReset = document.getElementById('btnResetEditProfile');
    if (btnReset) {
        btnReset.addEventListener('click', () => {
            if (window.CURRENT_USER) {
                const editNama = document.getElementById('editNama');
                if (editNama) editNama.value = window.CURRENT_USER.nama || '';
                const editEmail = document.getElementById('editEmail');
                if (editEmail) editEmail.value = window.CURRENT_USER.email || '';
            }
        });
    }

    // Sinkronkan data profil dari API saat pertama kali memuat
    fetchCurrentProfile();
}

async function fetchCurrentProfile() {
    try {
        const res = await fetch('api.php?action=get-profile');
        const data = await res.json();
        if (data.ok && data.user) {
            window.CURRENT_USER = data.user;
            updateAvatarDisplays(data.user.avatar_url, data.user.nama);

            // Update teks display di halaman profil jika ada
            const pNama = document.getElementById('profileNamaDisplay');
            if (pNama) pNama.textContent = data.user.nama;
            const pTileEmail = document.getElementById('profileTileEmail');
            if (pTileEmail) pTileEmail.textContent = data.user.email || '—';
            const topUserName = document.getElementById('topUserName');
            if (topUserName) topUserName.textContent = data.user.nama;
        }
    } catch (e) {}
}

function updateAvatarDisplays(avatarUrl, nama) {
    const inisial = (nama || (window.CURRENT_USER && window.CURRENT_USER.nama) || 'U').substring(0, 1).toUpperCase();

    // 1. Topbar Avatar
    const topAvatar = document.getElementById('topAvatar');
    const topImg = document.getElementById('topAvatarImg');
    const topInitials = document.getElementById('topAvatarInitials');
    if (topInitials) topInitials.textContent = inisial;

    if (avatarUrl && topImg) {
        topImg.onload = () => {
            topImg.style.display = 'block';
            if (topInitials) topInitials.style.display = 'none';
            if (topAvatar) topAvatar.classList.add('has-image');
        };
        topImg.onerror = () => {
            topImg.style.display = 'none';
            if (topInitials) topInitials.style.display = 'grid';
            if (topAvatar) topAvatar.classList.remove('has-image');
        };
        topImg.src = `${avatarUrl}?t=${Date.now()}`;
    } else if (topImg) {
        topImg.style.display = 'none';
        if (topInitials) topInitials.style.display = 'grid';
        if (topAvatar) topAvatar.classList.remove('has-image');
    }

    // 2. Profile Hero Avatar
    const heroBox = document.getElementById('profileAvatarDisplay');
    const heroImg = document.getElementById('profileHeroImg');
    const heroInitials = document.getElementById('profileHeroInitials');
    if (heroInitials) heroInitials.textContent = inisial;

    if (avatarUrl && heroImg) {
        heroImg.onload = () => {
            heroImg.style.display = 'block';
            if (heroInitials) heroInitials.style.display = 'none';
            if (heroBox) heroBox.classList.add('has-image');
        };
        heroImg.onerror = () => {
            heroImg.style.display = 'none';
            if (heroInitials) heroInitials.style.display = 'flex';
            if (heroBox) heroBox.classList.remove('has-image');
        };
        heroImg.src = `${avatarUrl}?t=${Date.now()}`;
    } else if (heroImg) {
        heroImg.style.display = 'none';
        if (heroInitials) heroInitials.style.display = 'flex';
        if (heroBox) heroBox.classList.remove('has-image');
    }

    // 3. Edit Preview Circle
    const editImg = document.getElementById('editAvatarImg');
    const editInitials = document.getElementById('editAvatarInitials');
    if (editInitials) editInitials.textContent = inisial;

    if (avatarUrl && editImg) {
        editImg.onload = () => {
            editImg.style.display = 'block';
            if (editInitials) editInitials.style.display = 'none';
        };
        editImg.onerror = () => {
            editImg.style.display = 'none';
            if (editInitials) editInitials.style.display = 'flex';
        };
        editImg.src = `${avatarUrl}?t=${Date.now()}`;
    } else if (editImg) {
        editImg.style.display = 'none';
        if (editInitials) editInitials.style.display = 'flex';
    }
}
