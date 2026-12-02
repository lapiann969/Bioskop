
import { XenditComponents } from "xendit-components-web";

document.addEventListener("DOMContentLoaded", () => {

// ==========================================
// 1. TIX BIOSKOP MODERN NOTIFICATION SYSTEM
// ==========================================

const toastContainer = document.getElementById("toast-container");

window.showToast = function (message, type = "success") {

    if (!toastContainer) return;

    const config = {
        success: {
            icon: "✓",
            title: "Berhasil!"
        },
        error: {
            icon: "✕",
            title: "Gagal!"
        },
        info: {
            icon: "i",
            title: "Informasi"
        },
        warning: {
            icon: "!",
            title: "Perhatian!"
        }
    };

    const selected = config[type] || config.success;

    const toast = document.createElement("div");
    toast.className = `modern-toast ${type}`;

    const icon = document.createElement("div");
    icon.className = "toast-icon";
    icon.textContent = selected.icon;

    const content = document.createElement("div");
    content.className = "toast-content";

    const title = document.createElement("div");
    title.className = "toast-title";
    title.textContent = selected.title;

    const description = document.createElement("div");
    description.className = "toast-message";
    description.textContent = message;

    content.append(title, description);

    const close = document.createElement("button");
    close.className = "toast-close";
    close.textContent = "×";
    close.setAttribute("aria-label", "Tutup notifikasi");

    toast.append(icon, content, close);
    toastContainer.appendChild(toast);

    let removed = false;

    function removeToast() {
        if (removed) return;

        removed = true;
        toast.classList.add("toast-hide");

        setTimeout(() => toast.remove(), 300);
    }

    close.addEventListener("click", removeToast);

    setTimeout(removeToast, 5000);
};


    // ==========================================
    // 2. NOTIFICATION DARI LARAVEL SESSION
    // ==========================================

    const serverToast = document.getElementById("server-toast");

    if (serverToast) {

        window.showToast(
            serverToast.dataset.message,
            serverToast.dataset.type
        );

    }


    // ==========================================
    // 3. PEMERIKSAAN STATUS PEMBAYARAN
    // ==========================================

    const statusElement = document.querySelector(
        "[data-payment-status-url]"
    );

    if (statusElement) {

        const statusUrl = statusElement.dataset.paymentStatusUrl;

        let checkingStatus = false;
        let paymentStatusInterval = null;

        async function checkPaymentStatus() {

            if (checkingStatus) return;

            checkingStatus = true;

            try {

                const response = await fetch(statusUrl, {
                    method: "GET",
                    headers: {
                        Accept: "application/json",
                    },
                });

                if (!response.ok) {
                    throw new Error("Gagal memeriksa status pembayaran.");
                }

                const data = await response.json();

                console.log("STATUS PEMBAYARAN:", data);

                if (
                    data.booking_status === "Paid" &&
                    data.payment_status === "Success"
                ) {

                    clearInterval(paymentStatusInterval);

                    window.location.reload();

                }

            } catch (error) {

                console.error("GAGAL CEK STATUS:", error);

            } finally {

                checkingStatus = false;

            }
        }

        checkPaymentStatus();

        paymentStatusInterval = setInterval(
            checkPaymentStatus,
            3000
        );
    }


    // ==========================================
    // 4. XENDIT CHANNEL PICKER
    // ==========================================

    const checkoutElement = document.querySelector(
        "[data-xendit-checkout]"
    );

    // Halaman tanpa Channel Picker tetap menjalankan polling.
    if (!checkoutElement) return;

    const componentsSdkKey = checkoutElement.dataset.sdkKey;

    const paymentContainer = document.getElementById(
        "xendit-payment-container"
    );

    const paymentChannelInput = document.getElementById(
        "xendit-payment-channel"
    );

    const continueButton = document.getElementById(
        "xendit-continue-button"
    );

    const paymentMessage = document.getElementById(
        "xendit-payment-message"
    );

    const channelForm = document.getElementById(
        "xendit-channel-form"
    );

    if (
        !componentsSdkKey ||
        !paymentContainer ||
        !paymentChannelInput ||
        !continueButton ||
        !paymentMessage ||
        !channelForm
    ) {

        console.error("Elemen checkout Xendit tidak lengkap.");

        return;
    }

    try {

        const components = new XenditComponents({
            componentsSdkKey,
        });

        // Dengarkan perubahan pilihan kanal pembayaran.
        components.addEventListener(
            "current-channel-changed",
            (event) => {

                const channelCode = event.channelCode;

                paymentChannelInput.value = channelCode || "";

                if (channelCode) {

                    continueButton.disabled = false;

                    paymentMessage.textContent =
                        "Kanal pembayaran berhasil dipilih.";

                } else {

                    continueButton.disabled = true;

                    paymentMessage.textContent =
                        "Silakan pilih metode pembayaran.";

                }

                console.log(
                    "KANAL PEMBAYARAN DIPILIH:",
                    channelCode
                );
            }
        );

        // Buat dan tampilkan Channel Picker asli dari Xendit.
        const channelPicker =
            components.createChannelPickerComponent();

        paymentContainer.replaceChildren(channelPicker);

        continueButton.disabled = true;

        // Pastikan kanal sudah dipilih sebelum form dikirim.
        channelForm.addEventListener("submit", (event) => {

            if (!paymentChannelInput.value) {

                event.preventDefault();

                paymentMessage.textContent =
                    "Pilih metode pembayaran terlebih dahulu.";

                continueButton.disabled = true;

                return;
            }

            continueButton.disabled = true;

            continueButton.textContent =
                "Menyiapkan QR Pembayaran...";

        });

    } catch (error) {

        console.error("XENDIT CHANNEL PICKER ERROR:", error);

        paymentMessage.textContent =
            "Komponen pembayaran gagal dimuat. Silakan muat ulang halaman.";

    }

});
