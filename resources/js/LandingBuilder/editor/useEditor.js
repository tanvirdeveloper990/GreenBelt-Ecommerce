// Editor state + every editing action (selection, tree changes, history, save/autosave).
import { computed, inject, provide, reactive, watch } from "vue";
import Swal from "sweetalert2";
import { clone, contains, findNode, insertNode, isContainer, locate, moveNode, normalizeNode, pathTo, removeNode, uid, walk, withNewIds } from "../core/schema";
import { createFromLibrary, definitionOf, make } from "../core/widgets";
import { del, get, post, put } from "../core/api";

const KEY = Symbol("landing-editor");
export const useEditor = () => inject(KEY);

export const DEVICE_WIDTHS = { desktop: null, laptop: 1280, tablet: 820, mobileLandscape: 667, mobile: 375 };

export function toast(title, icon = "success") {
    return Swal.fire({ toast: true, position: "bottom", icon, title, showConfirmButton: false, timer: 2600, timerProgressBar: true });
}

export function createEditor(props) {
    const state = reactive({
        page: { ...props.page },
        doc: { version: 1, root: (props.content?.root || []).map(normalizeNode) },
        settings: clone(props.settings),
        design: clone(props.design),
        components: Object.fromEntries((props.components || []).map((c) => [c.id, c.content])),
        componentList: (props.components || []).map((c) => ({ id: c.id, name: c.name })),
        templates: [...(props.templates || [])],
        catalog: props.catalog || { products: {}, collections: {} },
        selected: [],
        hovered: null,
        device: "desktop",
        styleState: "normal",
        leftTab: "elements",
        inspectorTab: "content",
        drag: null,
        dirty: false,
        saving: false,
        lastSaved: props.page?.updated_at || null,
        saveError: "",
        password: { action: "keep", value: "" },
        editingComponent: null, // { id, name, pageDoc } while editing a global component
        modal: null,
        zoom: 1,
        preview: false,
        menu: null,
    });

    // ---- history ---------------------------------------------------------------------
    const history = reactive({ past: [], future: [], labels: [] });
    let lastPush = 0;
    let lastLabel = "";
    const snapshot = () => JSON.stringify(state.doc.root);
    let current = snapshot();
    function commit(label = "Edit", { merge = false } = {}) {
        const next = snapshot();
        if (next === current) return;
        const now = Date.now();
        if (merge && label === lastLabel && now - lastPush < 800 && history.past.length) {
            // Typing in a field: keep one undo step for the whole burst.
        } else {
            history.past.push({ root: current, label });
            if (history.past.length > 100) history.past.shift();
        }
        history.future = [];
        current = next;
        lastPush = now;
        lastLabel = label;
        markDirty();
    }
    function restore(json) {
        state.doc.root = JSON.parse(json);
        current = json;
        state.selected = state.selected.filter((id) => findNode(state.doc.root, id));
        markDirty();
    }
    function undo() {
        const step = history.past.pop();
        if (!step) return;
        history.future.push({ root: current, label: step.label });
        restore(step.root);
    }
    function redo() {
        const step = history.future.pop();
        if (!step) return;
        history.past.push({ root: current, label: step.label });
        restore(step.root);
    }
    function jumpTo(index) {
        // index into past (0 = oldest); undo until history length === index
        while (history.past.length > index) undo();
    }

    // ---- selection --------------------------------------------------------------------
    const selectedNode = computed(() => (state.selected.length ? findNode(state.doc.root, state.selected[0]) : null));
    function select(id, additive = false) {
        if (!id) {
            state.selected = [];
            return;
        }
        if (additive) {
            state.selected = state.selected.includes(id) ? state.selected.filter((item) => item !== id) : [...state.selected, id];
        } else {
            state.selected = [id];
        }
        state.menu = null;
    }
    function selectParent() {
        const path = pathTo(state.doc.root, state.selected[0]);
        if (path.length > 1) select(path.at(-2).id);
    }
    const isLocked = (id) => pathTo(state.doc.root, id).some((node) => node.locked);

    // ---- tree edits -------------------------------------------------------------------
    /** Where a new element goes when clicked in the library: after the selection, or in the last section. */
    function defaultTarget() {
        const node = selectedNode.value;
        if (node && isContainer(node) && !node.locked) return { parentId: node.id, index: node.children.length };
        if (node) {
            const hit = locate(state.doc.root, node.id);
            return { parentId: hit.parent?.id || null, index: hit.index + 1 };
        }
        const last = state.doc.root.at(-1);
        if (last && isContainer(last)) return { parentId: last.id, index: last.children.length };
        return { parentId: null, index: state.doc.root.length };
    }
    /** Root accepts sections only: wrap anything else in a new section. */
    function wrapForTarget(node, parentId) {
        if (parentId === null && node.type !== "section") {
            if (["site-header", "site-footer", "announcement", "sticky-buy", "whatsapp", "global"].includes(node.type)) {
                return make("section", { boxed: false }, { paddingTop: "0", paddingBottom: "0", paddingLeft: "0", paddingRight: "0", gap: "0" }, [node], { name: definitionOf(node.type).label });
            }
            return make("section", {}, {}, [node]);
        }
        if (parentId !== null && node.type === "section") {
            // Nested section becomes a container.
            return { ...node, type: "container", props: { ...node.props, tag: "div" } };
        }
        return node;
    }
    function insert(node, parentId, index, label = "Add element") {
        const target = parentId === undefined ? defaultTarget() : { parentId, index };
        const wrapped = wrapForTarget(node, target.parentId);
        if (!insertNode(state.doc.root, target.parentId, target.index, wrapped)) return null;
        commit(label);
        select(node.id);
        return node;
    }
    function move(id, parentId, index) {
        if (isLocked(id)) return toast("This element is locked.", "info");
        const hit = locate(state.doc.root, id);
        if (!hit) return;
        if (parentId === null && hit.node.type !== "section") {
            // Moving a widget to the root: put it in a new section there.
            removeNode(state.doc.root, id);
            const section = wrapForTarget(hit.node, null);
            insertNode(state.doc.root, null, index, section);
        } else if (parentId !== null && hit.node.type === "section") {
            hit.node.type = "container";
            moveNode(state.doc.root, id, parentId, index);
        } else if (!moveNode(state.doc.root, id, parentId, index)) {
            return;
        }
        commit("Move element");
    }
    function update(id, mutate, label = "Edit", merge = true) {
        const node = findNode(state.doc.root, id);
        if (!node) return;
        mutate(node);
        commit(label, { merge });
    }
    function setProp(id, key, value) {
        update(id, (node) => {
            const keys = key.split(".");
            let target = node.props;
            keys.slice(0, -1).forEach((part) => {
                if (typeof target[part] !== "object" || target[part] === null) target[part] = {};
                target = target[part];
            });
            target[keys.at(-1)] = value;
        }, "Edit " + key);
    }
    function setStyle(id, key, value, device = null) {
        const bucket = state.styleState === "hover" ? "hover" : device || state.device;
        update(id, (node) => {
            node.style ||= {};
            node.style[bucket] ||= {};
            if (value === "" || value === null || value === undefined) delete node.style[bucket][key];
            else node.style[bucket][key] = value;
            if (!Object.keys(node.style[bucket]).length) delete node.style[bucket];
        }, "Style " + key);
    }
    function setAdvanced(id, key, value) {
        update(id, (node) => {
            node.advanced ||= {};
            if (value === "" || value === null || value === undefined || (Array.isArray(value) && !value.length)) delete node.advanced[key];
            else node.advanced[key] = value;
        }, "Advanced " + key);
    }
    function remove(ids = state.selected) {
        const list = ids.filter((id) => !isLocked(id));
        if (!list.length) return ids.length && toast("Locked elements cannot be deleted.", "info");
        list.forEach((id) => removeNode(state.doc.root, id));
        state.selected = [];
        commit(list.length > 1 ? `Delete ${list.length} elements` : "Delete element");
    }
    function duplicate(ids = state.selected) {
        const copies = [];
        [...ids].reverse().forEach((id) => {
            const hit = locate(state.doc.root, id);
            if (!hit) return;
            const copy = withNewIds(hit.node);
            hit.list.splice(hit.index + 1, 0, copy);
            copies.unshift(copy.id);
        });
        if (!copies.length) return;
        commit("Duplicate");
        state.selected = copies;
    }
    function toggleFlag(id, flag) {
        update(id, (node) => {
            if (node[flag]) delete node[flag];
            else node[flag] = true;
        }, flag === "hidden" ? "Show / hide" : "Lock / unlock", false);
    }

    // ---- clipboard --------------------------------------------------------------------
    function copy(ids = state.selected) {
        const nodes = ids.map((id) => findNode(state.doc.root, id)).filter(Boolean);
        if (!nodes.length) return;
        try { window.localStorage.setItem("lp-clipboard", JSON.stringify(nodes)); } catch {}
        toast(nodes.length > 1 ? `${nodes.length} elements copied` : "Copied");
    }
    function paste() {
        let nodes = [];
        try { nodes = JSON.parse(window.localStorage.getItem("lp-clipboard") || "[]"); } catch {}
        if (!Array.isArray(nodes) || !nodes.length) return toast("Nothing to paste", "info");
        const target = defaultTarget();
        let index = target.index;
        const ids = [];
        nodes.forEach((raw) => {
            const node = wrapForTarget(withNewIds(normalizeNode(raw)), target.parentId);
            insertNode(state.doc.root, target.parentId, index++, node);
            ids.push(node.id);
        });
        commit("Paste");
        state.selected = ids;
    }
    function copyStyle() {
        const node = selectedNode.value;
        if (!node) return;
        try { window.localStorage.setItem("lp-style-clipboard", JSON.stringify(node.style || {})); } catch {}
        toast("Style copied");
    }
    function pasteStyle() {
        let style = null;
        try { style = JSON.parse(window.localStorage.getItem("lp-style-clipboard") || "null"); } catch {}
        if (!style) return toast("No copied style", "info");
        state.selected.forEach((id) => {
            const node = findNode(state.doc.root, id);
            if (node && !node.locked) node.style = clone(style);
        });
        commit("Paste style");
    }

    // ---- global components / templates ------------------------------------------------
    async function saveAsGlobal(id = state.selected[0]) {
        const node = findNode(state.doc.root, id);
        if (!node || node.type === "global") return;
        const { value: name } = await Swal.fire({ title: "Save as global component", input: "text", inputValue: node.name || definitionOf(node.type).label, inputLabel: "Name", showCancelButton: true, confirmButtonText: "Save", confirmButtonColor: "#16745b", inputValidator: (v) => (!v ? "Enter a name" : undefined) });
        if (!name) return;
        try {
            const result = await post("/admin/landing-components", { name, content: node });
            state.components[result.component.id] = result.component.content;
            state.componentList.unshift({ id: result.component.id, name: result.component.name });
            const hit = locate(state.doc.root, id);
            hit.list.splice(hit.index, 1, { id: uid(), type: "global", props: { componentId: result.component.id }, style: {}, advanced: {}, name });
            commit("Save as global");
            toast(result.message);
        } catch (error) {
            toast(error.message, "error");
        }
    }
    function insertGlobal(componentId) {
        const item = state.componentList.find((c) => c.id === componentId);
        insert({ id: uid(), type: "global", props: { componentId }, style: {}, advanced: {}, name: item?.name }, undefined, undefined, "Insert global component");
    }
    function unlinkGlobal(id) {
        const hit = locate(state.doc.root, id);
        const content = hit && state.components[hit.node.props?.componentId];
        if (!content) return;
        const copy = withNewIds(content);
        hit.list.splice(hit.index, 1, copy);
        commit("Unlink global component");
        select(copy.id);
    }
    function editGlobal(id) {
        const node = findNode(state.doc.root, id);
        const componentId = node?.props?.componentId;
        if (!state.components[componentId]) return;
        commitPending();
        state.editingComponent = { id: componentId, name: state.componentList.find((c) => c.id === componentId)?.name || "Component", pageRoot: snapshot(), pageHistory: { past: [...history.past], future: [...history.future] } };
        state.doc.root = [clone(state.components[componentId])];
        current = snapshot();
        history.past = [];
        history.future = [];
        state.selected = [state.doc.root[0].id];
    }
    async function finishGlobal(save = true) {
        const editing = state.editingComponent;
        if (!editing) return;
        if (save) {
            const node = state.doc.root[0];
            if (!node) return toast("A component needs at least one element.", "error");
            try {
                const result = await put(`/admin/landing-components/${editing.id}`, { content: node });
                state.components[editing.id] = result.component.content;
                toast(result.message);
            } catch (error) {
                return toast(error.message, "error");
            }
        }
        state.doc.root = JSON.parse(editing.pageRoot);
        current = editing.pageRoot;
        history.past = editing.pageHistory.past;
        history.future = editing.pageHistory.future;
        state.editingComponent = null;
        state.selected = [];
        refreshCatalog();
    }
    async function deleteComponent(componentId) {
        const answer = await Swal.fire({ title: "Delete this global component?", text: "Pages that use it will show nothing in its place.", icon: "warning", showCancelButton: true, confirmButtonText: "Delete", confirmButtonColor: "#b42318" });
        if (!answer.isConfirmed) return;
        await del(`/admin/landing-components/${componentId}`);
        delete state.components[componentId];
        state.componentList = state.componentList.filter((c) => c.id !== componentId);
    }
    async function saveAsTemplate(kind, id = state.selected[0]) {
        const node = kind === "section" ? findNode(state.doc.root, id) : null;
        if (kind === "section" && !node) return;
        const { value } = await Swal.fire({
            title: kind === "page" ? "Save page as template" : "Save as section template",
            html: `<input id="lpt-name" class="swal2-input" placeholder="Template name" value="${kind === "page" ? (state.page.title || "").replace(/"/g, "&quot;") : ""}">` +
                (kind === "page" ? `<label style="display:flex;gap:8px;justify-content:center;align-items:center;margin-top:12px;font-size:14px"><input id="lpt-clear" type="checkbox" checked> Keep the design, remove product & business details</label><select id="lpt-cat" class="swal2-select">${Object.entries(props.templateCategories || {}).filter(([k]) => k !== "section").map(([k, v]) => `<option value="${k}" ${k === "saved" ? "selected" : ""}>${v}</option>`).join("")}</select>` : ""),
            showCancelButton: true, confirmButtonText: "Save template", confirmButtonColor: "#16745b",
            preConfirm: () => {
                const name = document.getElementById("lpt-name").value.trim();
                if (!name) return Swal.showValidationMessage("Enter a name");
                return { name, category: document.getElementById("lpt-cat")?.value, clear: !!document.getElementById("lpt-clear")?.checked };
            },
        });
        if (!value) return;
        try {
            const result = await post("/admin/landing-templates", { name: value.name, kind, category: value.category, content: kind === "page" ? state.doc : node, settings: kind === "page" ? state.settings : null, clear_product: !!value.clear });
            state.templates.unshift(result.template);
            toast(result.message);
        } catch (error) {
            toast(error.message, "error");
        }
    }
    async function insertTemplate(template, mode = "append") {
        try {
            const data = await get(`/admin/landing-templates/${template.id}`);
            if (data.kind === "section") {
                insert(withNewIds(normalizeNode(data.content)), undefined, undefined, "Insert section template");
            } else {
                const nodes = (data.content.root || []).map((node) => withNewIds(normalizeNode(node)));
                if (mode === "replace") state.doc.root = nodes;
                else state.doc.root.push(...nodes);
                commit("Import template");
                state.selected = [];
            }
            refreshCatalog();
            toast("Template added. Everything is editable.");
        } catch (error) {
            toast(error.message, "error");
        }
    }

    // ---- live catalog -----------------------------------------------------------------
    let catalogTimer;
    let catalogKey = "";
    function catalogSignature() {
        const parts = [state.page.product_id];
        const visit = (nodes) => walk(nodes, (node) => {
            const p = node.props || {};
            if (p.productId || p.productIds || node.type === "product-collection" || node.type === "product-categories" || node.type === "product-reviews" || node.type === "faq" || node.type === "testimonial" || node.type === "global") {
                parts.push(node.id, node.type, p.productId, JSON.stringify(p.productIds || []), p.source, p.categoryId, p.limit, p.componentId);
            }
        });
        visit(state.doc.root);
        Object.values(state.components).forEach((component) => component && visit([component]));
        return parts.join("|");
    }
    function refreshCatalog(force = false) {
        clearTimeout(catalogTimer);
        catalogTimer = setTimeout(async () => {
            const signature = catalogSignature();
            if (!force && signature === catalogKey) return;
            catalogKey = signature;
            try {
                const root = [...state.doc.root, ...Object.values(state.components).filter(Boolean)];
                state.catalog = await post("/admin/landing-pages/catalog", { content: { root }, product_id: state.page.product_id || null });
            } catch {
                /* keep the last data */
            }
        }, 400);
    }
    catalogKey = catalogSignature();
    watch(() => [state.doc.root, state.page.product_id], () => refreshCatalog(), { deep: true });

    // ---- saving -----------------------------------------------------------------------
    const backupKey = `lp-draft-${props.page.id}`;
    let autosaveTimer;
    function markDirty() {
        state.dirty = true;
        if (state.editingComponent) return;
        try { window.localStorage.setItem(backupKey, JSON.stringify({ version: state.page.version, content: state.doc, settings: state.settings, page: { title: state.page.title, slug: state.page.slug, product_id: state.page.product_id }, savedAt: Date.now() })); } catch {}
        clearTimeout(autosaveTimer);
        autosaveTimer = setTimeout(() => save("autosave"), 4000);
    }
    function commitPending() {
        clearTimeout(autosaveTimer);
    }
    watch(() => state.settings, () => markDirty(), { deep: true });
    watch(() => [state.page.title, state.page.slug, state.page.product_id], () => markDirty());

    async function save(mode = "save", extra = {}) {
        if (state.editingComponent) {
            if (mode !== "autosave") toast("Finish editing the global component first.", "info");
            return false;
        }
        if (state.saving) {
            if (mode === "autosave") return false;
            await new Promise((resolve) => setTimeout(resolve, 400));
            if (state.saving) return false;
        }
        if (mode === "autosave" && !state.dirty) return true;
        clearTimeout(autosaveTimer);
        state.saving = true;
        state.saveError = "";
        const sentDoc = snapshot();
        try {
            const result = await put(`/admin/landing-pages/${state.page.id}`, {
                version: state.page.version, mode, force: extra.force || false,
                title: state.page.title, slug: state.page.slug, product_id: state.page.product_id || null,
                publish_at: extra.publish_at || null,
                password_action: state.password.action, password: state.password.action === "set" ? state.password.value : null,
                content: state.doc, settings: state.settings,
            });
            Object.assign(state.page, result.page);
            state.password = { action: "keep", value: "" };
            state.lastSaved = new Date().toISOString();
            if (snapshot() === sentDoc) {
                state.dirty = false;
                try { window.localStorage.removeItem(backupKey); } catch {}
            }
            if (mode !== "autosave") toast(result.message);
            return true;
        } catch (error) {
            state.saveError = error.message;
            if (error.status === 409) {
                const answer = await Swal.fire({ title: "Changed somewhere else", text: error.message, icon: "warning", showDenyButton: true, showCancelButton: true, confirmButtonText: "Overwrite with my version", denyButtonText: "Reload latest", confirmButtonColor: "#b42318" });
                if (answer.isConfirmed) {
                    state.saving = false;
                    return save(mode === "autosave" ? "save" : mode, { ...extra, force: true });
                }
                if (answer.isDenied) {
                    try { window.localStorage.removeItem(backupKey); } catch {}
                    window.location.reload();
                }
            } else if (mode !== "autosave") {
                toast(error.message, "error");
            }
            return false;
        } finally {
            state.saving = false;
        }
    }
    async function publish(publishAt = null) {
        return save(publishAt ? "schedule" : "publish", { publish_at: publishAt });
    }
    async function unpublish() {
        try {
            const result = await post(`/admin/landing-pages/${state.page.id}/unpublish`);
            Object.assign(state.page, result.page);
            toast(result.message);
        } catch (error) {
            toast(error.message, "error");
        }
    }
    async function saveDesign() {
        try {
            const result = await put("/admin/landing-pages/design", { design: state.design });
            state.design = result.design;
            toast(result.message);
            return true;
        } catch (error) {
            toast(error.message, "error");
            return false;
        }
    }
    async function restoreRevision(revisionId) {
        const data = await get(`/admin/landing-pages/${state.page.id}/revisions/${revisionId}`);
        state.doc.root = (data.content.root || []).map(normalizeNode);
        state.settings = data.settings;
        commit("Restore revision");
        state.selected = [];
        toast("Revision restored. Save or publish to keep it.");
    }

    /** Offer to bring back unsaved work kept in this browser (e.g. after a crash or closed tab). */
    async function checkBackup() {
        let backup = null;
        try { backup = JSON.parse(window.localStorage.getItem(backupKey) || "null"); } catch {}
        if (!backup?.content) return;
        const serverTime = new Date(props.page.updated_at || 0).getTime();
        if (backup.savedAt <= serverTime || JSON.stringify(backup.content.root) === snapshot()) {
            try { window.localStorage.removeItem(backupKey); } catch {}
            return;
        }
        const answer = await Swal.fire({ title: "Restore unsaved changes?", text: `This browser kept changes from ${new Date(backup.savedAt).toLocaleString()} that were not saved.`, icon: "question", showCancelButton: true, confirmButtonText: "Restore", cancelButtonText: "Discard", confirmButtonColor: "#16745b" });
        if (answer.isConfirmed) {
            state.doc.root = (backup.content.root || []).map(normalizeNode);
            if (backup.settings) state.settings = backup.settings;
            if (backup.page) Object.assign(state.page, backup.page);
            commit("Restore unsaved changes");
        } else {
            try { window.localStorage.removeItem(backupKey); } catch {}
        }
    }

    /** Apply operations proposed by the AI assistant (already validated on the server). One undo step. */
    function applyAiOps(ops) {
        let count = 0;
        const topLevel = (id) => pathTo(state.doc.root, id)[0] || null;
        for (const op of ops) {
            const node = op.target_id ? findNode(state.doc.root, op.target_id) : null;
            if (node && isLocked(node.id)) continue;
            if (op.op === "set_text" && node) {
                node.props[op.key] = op.value;
            } else if (op.op === "set_prop" && node) {
                node.props[op.key] = op.value;
            } else if (op.op === "set_style" && node) {
                node.style ||= {};
                node.style[op.device] = { ...(node.style[op.device] || {}), [op.key]: op.value };
            } else if (op.op === "set_theme") {
                state.settings.theme ||= { colors: {}, fonts: {} };
                state.settings.theme.colors ||= {};
                state.settings.theme.fonts ||= {};
                if (op.key === "heading_font") state.settings.theme.fonts.heading = op.value;
                else if (op.key === "body_font") state.settings.theme.fonts.body = op.value;
                else if (op.key === "button_radius") state.settings.theme.buttonRadius = op.value;
                else state.settings.theme.colors = { ...state.settings.theme.colors, [op.key]: op.value };
            } else if (op.op === "remove" && node) {
                removeNode(state.doc.root, node.id);
            } else if (op.op === "insert_section") {
                let section = createFromLibrary({ preset: op.preset });
                if (section.type !== "section") section = make("section", {}, {}, [section]);
                if (op.value) {
                    const heading = [];
                    walk([section], (n) => { if (n.type === "heading") heading.push(n); });
                    if (heading[0]) heading[0].props.text = op.value;
                    else section.children.unshift(make("heading", { text: op.value, tag: "h2" }, { textAlign: "center" }));
                }
                const anchor = node ? topLevel(node.id) : null;
                let index = anchor ? state.doc.root.indexOf(anchor) + 1 : state.doc.root.length;
                if (!anchor) {
                    const footer = state.doc.root.findIndex((n) => n.props?.role === "footer" || n.children?.some((c) => c.type === "site-footer"));
                    if (footer >= 0) index = footer;
                }
                state.doc.root.splice(index, 0, section);
            } else {
                continue;
            }
            count++;
        }
        if (count) commit("AI assistant");
        return count;
    }
    const findById = (id) => findNode(state.doc.root, id);

    function onInlineEdit(id, key, value) {
        const node = findNode(state.doc.root, id);
        if (node && node.props[key] !== value) {
            node.props[key] = value;
            commit("Edit text");
        }
    }

    const editor = {
        state, history, selectedNode, commit, undo, redo, jumpTo, select, selectParent, isLocked, insert, move, update, setProp, setStyle,
        setAdvanced, remove, duplicate, toggleFlag, copy, paste, copyStyle, pasteStyle, saveAsGlobal, insertGlobal, unlinkGlobal,
        editGlobal, finishGlobal, deleteComponent, saveAsTemplate, insertTemplate, refreshCatalog, save, publish, unpublish, saveDesign,
        restoreRevision, checkBackup, onInlineEdit, applyAiOps, findById, ai: props.ai || { available: false }, stylePresets: props.stylePresets || [], contains, canScripts: props.canScripts, categories: props.categories || [],
        templateCategories: props.templateCategories || {}, store: props.store || {},
    };
    provide(KEY, editor);
    return editor;
}
