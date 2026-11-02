import type { DomainEvent } from '@/types';

/** Libellés des phases et des événements du moteur, pour le journal et l'en-tête. */
export const phaseLabels: Record<string, string> = {
    'survivors.actions': 'Tour des Survivants',
    'survivors.discover': 'Découverte',
    'encounter.attack': 'Rencontre : attaque',
    'killer.actions': 'Tour du Tueur',
    'encounter.defender': 'Rencontre : choix du défenseur',
    'encounter.roll': 'Rencontre : lancer de dés',
    'encounter.escape': 'Rencontre : fuite',
    finished: 'Partie terminée',
};

export const winReasons: Record<string, string> = {
    survivor_eliminated: 'un Survivant a été éliminé',
    escaped_main_exit: 'les Survivants se sont enfuis par la grande porte',
    escaped_hidden_exit: 'les Survivants se sont enfuis par la sortie cachée',
    rescued: 'les secours sont arrivés',
    discover_deck_empty:
        "il n'y avait plus rien à découvrir : la nuit a eu raison des Survivants",
};

type Names = (code: string) => string;

/** Conseil affiché dans le panneau d'actions, selon la phase et le camp. */
export function phaseHint(
    phase: string,
    side: 'killer' | 'survivors',
    myTurn: boolean,
): string {
    if (!myTurn) {
        return side === 'killer'
            ? 'Les Survivants jouent. Tu entendras leurs bruits à la fin de leur tour.'
            : 'Le Tueur joue. Restez discrets…';
    }

    const hints: Record<string, Record<string, string>> = {
        survivors: {
            'survivors.actions':
                'Une action par Survivant : se déplacer, fouiller, réparer la radio, utiliser un objet… Fouiller et réparer font souvent du bruit.',
            'survivors.discover':
                "Un Survivant fouille les recoins : 2 cartes, l'équipe en garde une. Si la pioche est vide, la nuit est perdue.",
            'encounter.defender':
                'Choisissez qui affronte le Tueur. La peur retire des dés.',
            'encounter.roll':
                'Lancez les dés ; une arme ou un piège ajoute au total. Égaler la force du Tueur suffit à le repousser.',
            'encounter.escape':
                "Chaque Survivant présent peut faire un pas pour s'éloigner, ou rester. Le Tueur ne voit pas où vous allez.",
        },
        killer: {
            'killer.actions':
                "Cartes rapides d'abord, puis 2 actions (bouger, fouiller, sentir une zone) ou une carte spéciale, et enfin une carte lente.",
            'encounter.attack':
                "Une carte d'attaque augmente ta force pour cette rencontre. Sinon, attaque directement.",
        },
    };

    return hints[side][phase] ?? '';
}

export function eventText(
    event: DomainEvent,
    name: Names,
    card: Names = (c) => c,
): string | null {
    // eslint-disable-next-line @typescript-eslint/no-explicit-any
    const p = event.payload as Record<string, any>;

    switch (event.type) {
        case 'turn.started':
            return p.side === 'killer'
                ? `Manche ${p.round} : au Tueur de jouer.`
                : `Manche ${p.round} : aux Survivants de jouer.`;
        case 'noise.announced':
            return (p.locations as string[]).length
                ? `Bruit entendu : ${(p.locations as string[]).map(name).join(', ')}.`
                : 'Aucun bruit.';
        case 'killer.moved':
            return `Le Tueur va de ${name(p.from)} à ${name(p.to)}.`;
        case 'killer.searched':
            return (p.found as string[]).length
                ? `Le Tueur fouille ${name(p.location)} et trouve ${(p.found as string[]).join(', ')} !`
                : `Le Tueur fouille ${name(p.location)} : personne.`;
        case 'killer.level_up':
            return `Le Tueur passe niveau ${p.level} (force ${p.strength}).`;
        case 'encounter.defender_chosen':
            return `${p.survivor} fait face au Tueur.`;
        case 'encounter.dice_rolled':
            return `${p.survivor} lance [${(p.dice as number[]).join(', ')}] = ${p.total} contre une force de ${p.strength}.`;
        case 'encounter.repelled':
            return `${p.survivor} repousse le Tueur !`;
        case 'survivor.wounded':
            return `${p.survivor} est blessé (${p.health} PV).`;
        case 'survivor.eliminated':
            return `${p.survivor} est éliminé.`;
        case 'survivor.moved':
            return `${p.survivor} se déplace en ${name(p.to)}.`;
        case 'survivor.found_key':
            return `${p.survivor} trouve une clé (${p.keys}).`;
        case 'survivor.found_item':
            return `${p.survivor} trouve un objet : ${card(p.card)}.`;
        case 'survivor.discarded_item':
            return `${p.survivor} doit abandonner ${card(p.card)} (inventaire plein).`;
        case 'survivor.made_noise':
            return `${p.survivor} a fait du bruit en ${name(p.location)}.`;
        case 'survivor.passed':
            return `${p.survivor} attend.`;
        case 'survivor.escaped':
            return `${p.survivor} se replie en ${name(p.to)}.`;
        case 'survivor.repaired':
            return `${p.survivor} répare la radio (+${p.gain}).`;
        case 'radio.progress':
            return `Radio : ${p.repair}/${p.needed}.`;
        case 'radio.repaired':
            return `La radio fonctionne ! Les secours arrivent dans ${p.rounds_left} manches.`;
        case 'rescue.approaching':
            return `Secours : encore ${p.rounds_left} manche(s).`;
        case 'discover.drawn':
            return `${p.survivor} découvre : ${(p.cards as string[]).map(card).join(' ou ')}.`;
        case 'survivor.found_map':
            return `${p.survivor} trouve la carte du passage caché.`;
        case 'fear.added':
            return `${p.survivor} a peur (${p.fear}).`;
        case 'fear.removed':
            return `${p.survivor} reprend ses esprits.`;
        case 'survivor.panicked':
            return `${p.survivor} panique et crie en ${name(p.at)} !`;
        case 'survivor.healed':
            return `${p.survivor} est soigné (${p.health} PV).`;
        case 'survivor.used_item':
            return `${p.survivor} utilise ${card(p.card)}.`;
        case 'encounter.item_used':
            return `${p.survivor} se défend avec ${card(p.card)} (+${p.bonus}).`;
        case 'trap.set':
            return `${p.survivor} pose un piège en ${name(p.location)}.`;
        case 'trap.sprung':
            return `Le piège se déclenche en ${name(p.location)} !`;
        case 'firecracker.thrown':
            return `${p.survivor} lance un pétard en ${name(p.location)}.`;
        case 'block.placed':
            return `Une porte est bloquée (${(p.door as string).replace('|', ' – ')}).`;
        case 'block.removed':
            return p.by === 'survivors'
                ? `Une porte a été dégagée (${(p.door as string).replace('|', ' – ')}).`
                : `Blocage retiré (${(p.door as string).replace('|', ' – ')}).`;
        case 'killer.played_card':
            return `Le Tueur joue « ${p.name ?? card(p.card)} ».`;
        case 'killer.hastened':
            return `Le Tueur accélère (${p.actions_left} actions).`;
        case 'killer.dread':
            return `Une terreur s'abat sur la zone ${({ red: 'rouge', blue: 'bleue', green: 'verte' } as Record<string, string>)[p.zone] ?? p.zone}.`;
        case 'killer.ferocity':
            return `Le Tueur redouble de férocité (+${p.bonus} de force).`;
        case 'killer.vanished':
            return `Le Tueur disparaît dans l'ombre…`;
        case 'killer.stealth_moved':
            return `Tu te glisses en secret jusqu'en ${name(p.to)}.`;
        case 'killer.reappeared':
            return `Le Tueur réapparaît en ${name(p.location)} !`;
        case 'killer.sensed':
            return `Le Tueur sent la zone ${({ red: 'rouge', blue: 'bleue', green: 'verte' } as Record<string, string>)[p.zone] ?? p.zone} : ${p.present ? "quelqu'un est là" : 'personne'}.`;
        case 'killer.stalked':
            return `Le Tueur piste la zone ${({ red: 'rouge', blue: 'bleue', green: 'verte' } as Record<string, string>)[p.zone] ?? p.zone} : ${p.count} Survivant(s).`;
        case 'killer.howled':
            return `Un cri résonne à ${p.range} pas à la ronde.`;
        case 'killer.unlocked':
            return `Niveau ${p.level} : ${p.count} nouvelle(s) carte(s) rejoignent le deck du Tueur.`;
        case 'encounter.attack':
            return `Le Tueur attaque (force ${p.strength}).`;
        case 'game.finished':
            return `Fin de partie : victoire ${p.winner === 'killer' ? 'du Tueur' : 'des Survivants'}.`;
        default:
            return null; // événements techniques (tailles de decks, etc.)
    }
}
