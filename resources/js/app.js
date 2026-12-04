import {
    BarController,
    BarElement,
    CategoryScale,
    Chart,
    Legend,
    LinearScale,
    Tooltip,
} from 'chart.js';

Chart.register(
    BarController,
    BarElement,
    CategoryScale,
    LinearScale,
    Tooltip,
    Legend
);

function initVotesChart() {
    const canvas = document.getElementById('votesChart');
    if (!canvas) {
        return;
    }

    const raw = canvas.dataset.candidates;
    if (!raw) {
        return;
    }

    let candidates = [];
    try {
        candidates = JSON.parse(raw);
    } catch {
        return;
    }

    if (!Array.isArray(candidates) || candidates.length === 0) {
        return;
    }

    const labels = candidates.map((item) => item.name);
    const votes = candidates.map((item) => Number(item.votes) || 0);
    const percentages = candidates.map((item) => Number(item.percentage) || 0);

    new Chart(canvas, {
        type: 'bar',
        data: {
            labels,
            datasets: [
                {
                    label: 'Jumlah Suara',
                    data: votes,
                    backgroundColor: '#6366F1',
                    hoverBackgroundColor: '#818CF8',
                    borderRadius: 8,
                    maxBarThickness: 56,
                },
            ],
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    display: false,
                },
                tooltip: {
                    backgroundColor: '#18181B',
                    titleColor: '#FAFAFA',
                    bodyColor: '#A1A1AA',
                    borderColor: '#27272A',
                    borderWidth: 1,
                    padding: 10,
                    callbacks: {
                        label(context) {
                            const index = context.dataIndex;
                            const count = votes[index] ?? 0;
                            const pct = (percentages[index] ?? 0).toFixed(1).replace('.', ',');
                            return ` ${count} suara (${pct}%)`;
                        },
                    },
                },
            },
            scales: {
                x: {
                    grid: {
                        display: false,
                    },
                    ticks: {
                        color: '#A1A1AA',
                        font: {
                            size: 12,
                        },
                    },
                    border: {
                        color: '#27272A',
                    },
                },
                y: {
                    beginAtZero: true,
                    ticks: {
                        precision: 0,
                        color: '#A1A1AA',
                        font: {
                            size: 12,
                        },
                    },
                    grid: {
                        color: '#27272A',
                    },
                    border: {
                        color: '#27272A',
                    },
                },
            },
        },
    });
}

function initPhotoPreview() {
    const input = document.getElementById('photo');
    const previewImg = document.getElementById('photoPreview');
    const placeholder = document.getElementById('photoPlaceholder');
    const fileError = document.getElementById('photoClientError');

    if (!input || !previewImg) {
        return;
    }

    input.addEventListener('change', () => {
        if (fileError) {
            fileError.textContent = '';
            fileError.classList.add('hidden');
        }

        const file = input.files?.[0];
        if (!file) {
            return;
        }

        const allowedTypes = ['image/jpeg', 'image/png'];
        if (!allowedTypes.includes(file.type)) {
            if (fileError) {
                fileError.textContent = 'Format foto harus JPG, JPEG, atau PNG.';
                fileError.classList.remove('hidden');
            }
            return;
        }

        if (file.size > 2 * 1024 * 1024) {
            if (fileError) {
                fileError.textContent = 'Ukuran foto maksimal 2 MB.';
                fileError.classList.remove('hidden');
            }
            return;
        }

        const reader = new FileReader();
        reader.onload = (event) => {
            if (typeof event.target?.result === 'string') {
                previewImg.src = event.target.result;
                previewImg.classList.remove('hidden');
                if (placeholder) {
                    placeholder.classList.add('hidden');
                }
            }
        };
        reader.readAsDataURL(file);
    });
}

function initVotingKiosk() {
    const kiosk = document.getElementById('votingKiosk');
    if (!kiosk) {
        return;
    }

    const board = document.getElementById('votingBoard');
    const successScreen = document.getElementById('voteSuccessScreen');
    const modal = document.getElementById('confirmVoteModal');
    const photoEl = document.getElementById('confirmCandidatePhoto');
    const nameEl = document.getElementById('confirmCandidateName');
    const errorEl = document.getElementById('confirmModalError');
    const cancelBtn = document.getElementById('cancelVoteButton');
    const submitBtn = document.getElementById('submitVoteButton');
    const reloadWrap = document.getElementById('conflictReloadWrap');
    const reloadBtn = document.getElementById('reloadKioskButton');
    const cards = kiosk.querySelectorAll('[data-candidate-card]');

    if (!modal || !cancelBtn || !submitBtn || !board || !successScreen) {
        return;
    }

    const voteUrl = kiosk.dataset.voteUrl || '/vote';
    const homeUrl = kiosk.dataset.homeUrl || '/';
    const requestId = kiosk.dataset.requestId || '';
    const ballotEpoch = Number(kiosk.dataset.ballotEpoch || 0);
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

    let selectedCandidateId = null;
    let lastTriggerButton = null;
    let isSubmitting = false;

    const resetError = () => {
        if (errorEl) {
            errorEl.textContent = '';
            errorEl.classList.add('hidden');
        }
        if (reloadWrap) {
            reloadWrap.classList.add('hidden');
        }
    };

    const showError = (message, showReload = false) => {
        if (errorEl) {
            errorEl.textContent = message;
            errorEl.classList.remove('hidden');
        }
        if (reloadWrap) {
            reloadWrap.classList.toggle('hidden', !showReload);
        }
    };

    const openModal = (button) => {
        selectedCandidateId = Number(button.dataset.candidateId);
        lastTriggerButton = button;

        if (photoEl) {
            photoEl.src = button.dataset.candidatePhoto || '';
            photoEl.alt = button.dataset.candidateName || '';
        }
        if (nameEl) {
            nameEl.textContent = button.dataset.candidateName || '';
        }

        resetError();
        modal.classList.remove('hidden');
        modal.classList.add('flex');
        cancelBtn.focus();
    };

    const closeModal = () => {
        if (isSubmitting) {
            return;
        }

        modal.classList.add('hidden');
        modal.classList.remove('flex');
        selectedCandidateId = null;
        resetError();

        if (lastTriggerButton) {
            lastTriggerButton.focus();
        }
    };

    cards.forEach((button) => {
        button.addEventListener('click', () => openModal(button));
    });

    cancelBtn.addEventListener('click', closeModal);

    if (reloadBtn) {
        reloadBtn.addEventListener('click', () => {
            window.location.replace(homeUrl);
        });
    }

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && !modal.classList.contains('hidden')) {
            closeModal();
        }
    });

    submitBtn.addEventListener('click', async () => {
        if (isSubmitting || !selectedCandidateId) {
            return;
        }

        isSubmitting = true;
        submitBtn.disabled = true;
        cancelBtn.disabled = true;
        submitBtn.textContent = 'Menyimpan...';
        resetError();

        try {
            const response = await fetch(voteUrl, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    Accept: 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                },
                body: JSON.stringify({
                    candidate_id: selectedCandidateId,
                    request_id: requestId,
                    ballot_epoch: ballotEpoch,
                }),
            });

            const payload = await response.json().catch(() => ({}));

            if (response.ok) {
                modal.classList.add('hidden');
                modal.classList.remove('flex');
                board.classList.add('hidden');
                successScreen.classList.remove('hidden');
                selectedCandidateId = null;

                window.setTimeout(() => {
                    window.location.replace(homeUrl);
                }, 3000);
                return;
            }

            const message = typeof payload.message === 'string' && payload.message.trim() !== ''
                ? payload.message
                : 'Terjadi gangguan saat menyimpan suara. Silakan coba lagi atau hubungi petugas.';

            const isConflict = response.status === 409 || response.status === 419;
            showError(message, isConflict);
        } catch {
            showError(
                'Koneksi terputus sebelum status penyimpanan terkonfirmasi. Anda dapat mencoba lagi atau meminta petugas memeriksa total suara terlebih dahulu.',
                false
            );
        } finally {
            if (successScreen.classList.contains('hidden')) {
                isSubmitting = false;
                submitBtn.disabled = false;
                cancelBtn.disabled = false;
                submitBtn.textContent = 'Ya, saya yakin';
            }
        }
    });
}

function initCandidateProfiles() {
    document.querySelectorAll('[data-profile-counter]').forEach((input) => {
        const counter = document.getElementById(input.dataset.profileCounter);
        if (!counter) return;
        const update = () => { counter.textContent = `${input.value.length} / ${input.maxLength}`; };
        input.addEventListener('input', update);
        update();
    });

    document.querySelectorAll('[data-profile-open]').forEach((trigger) => {
        const dialog = document.getElementById(trigger.dataset.profileOpen);
        if (!(dialog instanceof HTMLDialogElement)) return;
        const close = dialog.querySelector('[data-profile-close]');
        trigger.addEventListener('click', () => {
            if (!dialog.open) {
                dialog.showModal();
                close?.focus();
            }
        });
        close?.addEventListener('click', () => dialog.close());
        dialog.addEventListener('close', () => trigger.focus());
    });
}

document.addEventListener('DOMContentLoaded', () => {
    initCandidateProfiles();
    initVotesChart();
    initPhotoPreview();
    initVotingKiosk();
});
