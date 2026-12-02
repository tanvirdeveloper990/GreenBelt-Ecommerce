// Icons for the editor UI (library tiles, navigator). Explicit imports keep the bundle small.
import {
    Award, BadgeCheck, BadgePercent, Boxes, ChevronsLeftRight, ClipboardList, Clock, Code, Columns2, Columns3, Columns4, Component,
    FileText, Flame, Gauge, Grid3x3, Hash, Heading1, Image, Images, Info, LayoutGrid, List, ListChecks, Mail, Maximize, Megaphone,
    MessageCircle, MousePointerClick, MoveVertical, Package, Palette, PanelBottom, PanelTop, PanelsTopLeft, Plus, Quote,
    RectangleHorizontal, Send, SeparatorHorizontal, Share2, ShieldCheck, ShoppingCart, Smile, Sparkles, Square, SquareDashed, Star,
    StickyNote, Table, Tag, Timer, ToggleLeft, Truck, Type, Video, Zap,
} from "@lucide/vue";

export const editorIcons = {
    Award, BadgeCheck, BadgePercent, Boxes, ChevronsLeftRight, ClipboardList, Clock, Code, Columns2, Columns3, Columns4, Component,
    FileText, Flame, Gauge, Grid3x3, Hash, Heading1, Image, Images, Info, LayoutGrid, List, ListChecks, Mail, Maximize, Megaphone,
    MessageCircle, MousePointerClick, MoveVertical, Package, Palette, PanelBottom, PanelTop, PanelsTopLeft, Plus, Quote,
    RectangleHorizontal, Send, SeparatorHorizontal, Share2, ShieldCheck, ShoppingCart, Smile, Sparkles, Square, SquareDashed, Star,
    StickyNote, Table, Tag, Timer, ToggleLeft, Truck, Type, Video, Zap,
};
export const editorIcon = (name) => editorIcons[name] || Square;
