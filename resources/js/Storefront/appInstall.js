import { ref } from "vue";

const standalone = window.matchMedia("(display-mode: standalone)");
const isAppleMobile = /iPhone|iPad|iPod/.test(navigator.userAgent)
    || (navigator.platform === "MacIntel" && navigator.maxTouchPoints > 1);
let installPrompt;

export const isInstalled = ref(standalone.matches || navigator.standalone === true);
export const isInstalling = ref(false);
export const installMessage = ref("");

window.addEventListener("beforeinstallprompt", (event) => {
    event.preventDefault();
    installPrompt = event;
    installMessage.value = "";
});

window.addEventListener("appinstalled", () => {
    isInstalled.value = true;
    installPrompt = undefined;
    installMessage.value = "";
});

const workerUrl = document.querySelector('meta[name="storefront-service-worker"]')?.content;
if (workerUrl && "serviceWorker" in navigator) {
    navigator.serviceWorker.register(workerUrl).catch((error) => {
        console.warn("Storefront service worker registration failed.", error);
    });
}

function browserInstallInstructions() {
    if (isAppleMobile) {
        return "Open the Share menu, choose Add to Home Screen, then tap Add.";
    }
    if (navigator.platform.startsWith("Mac") && /Version\/.*Safari/.test(navigator.userAgent)) {
        return "In Safari, open File and choose Add to Dock.";
    }
    return "Open your browser menu and choose Install app or Add to Home screen, if available.";
}

export async function installApp() {
    if (isInstalled.value || isInstalling.value) return;
    const prompt = installPrompt;
    if (!prompt) {
        installMessage.value = browserInstallInstructions();
        return;
    }

    installPrompt = undefined;
    isInstalling.value = true;
    installMessage.value = "";
    try {
        const { outcome } = await prompt.prompt();
        if (outcome === "accepted") isInstalled.value = true;
    } catch {
        installMessage.value = browserInstallInstructions();
    } finally {
        isInstalling.value = false;
    }
}
