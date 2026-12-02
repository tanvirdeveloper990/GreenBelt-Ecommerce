// Design tree helpers. A page is { version, root: Node[] }.
// Node = { id, type, name?, props, style: { desktop, laptop, tablet, mobileLandscape, mobile, hover }, advanced, hidden?, locked?, children? }
export const SCHEMA_VERSION = 1;
export const CONTAINER_TYPES = ["section", "container"];
export const DEVICES = ["desktop", "laptop", "tablet", "mobileLandscape", "mobile"];
export const DEVICE_LABELS = { desktop: "Desktop", laptop: "Laptop", tablet: "Tablet", mobileLandscape: "Mobile landscape", mobile: "Mobile" };

export const uid = () => "n_" + Math.random().toString(36).slice(2, 8) + Date.now().toString(36).slice(-3);
export const clone = (value) => (value === undefined ? undefined : JSON.parse(JSON.stringify(value)));
export const isContainer = (node) => !!node && CONTAINER_TYPES.includes(node.type);

export function normalizeNode(node) {
    const clean = {
        id: node.id || uid(),
        type: node.type,
        props: node.props || {},
        style: node.style || {},
        advanced: node.advanced || {},
    };
    if (node.name) clean.name = node.name;
    if (node.hidden) clean.hidden = true;
    if (node.locked) clean.locked = true;
    if (isContainer(node)) clean.children = (node.children || []).map(normalizeNode);
    return clean;
}

export function withNewIds(node) {
    const copy = clone(node);
    const visit = (item) => {
        item.id = uid();
        (item.children || []).forEach(visit);
    };
    visit(copy);
    return copy;
}

export function walk(nodes, fn, parent = null, depth = 0) {
    for (let index = 0; index < nodes.length; index++) {
        const node = nodes[index];
        if (fn(node, parent, index, depth) === false) return false;
        if (node.children && walk(node.children, fn, node, depth + 1) === false) return false;
    }
    return true;
}

/** @returns {{node, parent, list, index} | null} */
export function locate(root, id) {
    let found = null;
    walk(root, (node, parent, index) => {
        if (node.id === id) {
            found = { node, parent, list: parent ? parent.children : root, index };
            return false;
        }
    });
    return found;
}

export const findNode = (root, id) => locate(root, id)?.node || null;

export function pathTo(root, id) {
    const path = [];
    const search = (nodes) => {
        for (const node of nodes) {
            path.push(node);
            if (node.id === id) return true;
            if (node.children && search(node.children)) return true;
            path.pop();
        }
        return false;
    };
    return search(root) ? path : [];
}

export function contains(node, id) {
    if (!node) return false;
    if (node.id === id) return true;
    return (node.children || []).some((child) => contains(child, id));
}

export function removeNode(root, id) {
    const hit = locate(root, id);
    if (!hit) return null;
    hit.list.splice(hit.index, 1);
    return hit.node;
}

export function childrenOf(root, parentId) {
    if (!parentId) return root;
    const parent = findNode(root, parentId);
    return parent && isContainer(parent) ? parent.children : null;
}

export function insertNode(root, parentId, index, node) {
    const list = childrenOf(root, parentId);
    if (!list) return false;
    list.splice(Math.max(0, Math.min(index ?? list.length, list.length)), 0, node);
    return true;
}

/** Move a node; refuses to drop a container into itself. */
export function moveNode(root, id, parentId, index) {
    const hit = locate(root, id);
    if (!hit) return false;
    if (parentId && contains(hit.node, parentId)) return false;
    const target = childrenOf(root, parentId);
    if (!target) return false;
    let at = index ?? target.length;
    if (target === hit.list && hit.index < at) at -= 1;
    hit.list.splice(hit.index, 1);
    target.splice(Math.max(0, Math.min(at, target.length)), 0, hit.node);
    return true;
}

export function countNodes(root) {
    let count = 0;
    walk(root, () => { count++; });
    return count;
}

/** Style value for a device, falling back through larger devices (desktop-first cascade). */
export function resolvedStyle(node, device, key) {
    const order = DEVICES.slice(0, DEVICES.indexOf(device) + 1).reverse();
    for (const d of order) {
        const value = node.style?.[d]?.[key];
        if (value !== undefined && value !== "") return { value, from: d };
    }
    return { value: undefined, from: null };
}
