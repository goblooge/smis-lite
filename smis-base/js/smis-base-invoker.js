/**
 * SmisInvoker
 * Memanggil fungsi secara dinamis via path string dengan kedalaman arbitrary (1, 2, n tingkat)
 * dan mengirimkan parameter payload (JSON/Object).
 *
 * @param {string} path - Target path fungsi (contoh: "myfunct", "myvar.functx", "myvar.parameterx.trufunc")
 * @param {any} [payload=null] - Parameter data/JSON yang diteruskan ke target fungsi
 * @param {object} [scope=globalThis] - Root context pencarian (default: globalThis / window)
 * @returns {any} Mengembalikan nilai return dari fungsi yang dipanggil
 */
function SmisInvoker(path, payload = null, scope = globalThis) {
    if (typeof path !== "string" || !path.trim()) {
        console.error("[SmisInvoker] Path harus berupa string yang valid.");
        return undefined;
    }

    const parts = path.trim().split(".");
    const targetMethodName = parts.pop();

    let parent = scope;

    // Telusuri hierarki objek sampai parent paling dekat dengan target fungsi
    for (const part of parts) {
        if (parent == null || typeof parent !== "object") {
            console.warn(`[SmisInvoker] Bagian objek '${part}' tidak ditemukan di jalur '${path}'.`);
            return undefined;
        }
        parent = parent[part];
    }

    // Cek apakah target pada parent adalah fungsi yang valid
    if (parent && typeof parent[targetMethodName] === "function") {
        const targetFn = parent[targetMethodName];
        // Jika payload adalah array dan fungsi tujuan mendeklarasikan lebih dari 1 parameter (positional)
        if (Array.isArray(payload) && targetFn.length > 1) {
            return targetFn.apply(parent, payload);
        }
        // Eksekusi fungsi dengan binding context `this` ke parent-nya
        return targetFn.call(parent, payload);
    }

    console.warn(`[SmisInvoker] Fungsi '${targetMethodName}' tidak ditemukan pada jalur '${path}'.`);
    return undefined;
}