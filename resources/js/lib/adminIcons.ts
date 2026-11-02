import type { LucideIcon } from '@lucide/vue';
import {
    ChartColumn,
    Castle,
    Layers,
    LayoutList,
    Map,
    MapPin,
    MessageSquare,
    ScrollText,
    Shield,
    Skull,
    Swords,
    UserCog,
    Users,
    Waypoints,
} from '@lucide/vue';

/**
 * Icônes autorisées dans config/admin_menu.php (clé "icon").
 * Ajouter ici toute nouvelle icône utilisée par une entrée du menu admin.
 */
const icons: Record<string, LucideIcon> = {
    castle: Castle,
    chart: ChartColumn,
    layers: Layers,
    map: Map,
    'map-pin': MapPin,
    'message-square': MessageSquare,
    'scroll-text': ScrollText,
    shield: Shield,
    skull: Skull,
    swords: Swords,
    'user-cog': UserCog,
    users: Users,
    waypoints: Waypoints,
};

export function adminIcon(name: string): LucideIcon {
    return icons[name] ?? LayoutList;
}
