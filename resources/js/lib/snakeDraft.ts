export interface DraftPlayer {
    id: number | null;
    first_name: string;
    last_name: string;
    average: number;
    is_new: boolean;
}

export type Position = 'A' | 'B' | 'C' | 'D';

export interface DraftAssignment extends DraftPlayer {
    position: Position;
    rank: number;
}

export interface DraftTeam {
    number: number;
    players: DraftAssignment[];
}

export function generateSnakeDraft(
    players: DraftPlayer[]
): DraftTeam[] {
    if (players.length !== 24) {
        throw new Error('Exactly 24 golfers are required.');
    }

    const ranked = [...players].sort((a, b) => {
        const difference = a.average - b.average;

        if (difference !== 0) {
            return difference;
        }

        return `${a.last_name} ${a.first_name}`.localeCompare(
            `${b.last_name} ${b.first_name}`
        );
    });

    const teams: DraftTeam[] = Array.from(
        { length: 6 },
        (_, index) => ({
            number: index + 1,
            players: [],
        })
    );

    const positions: Position[] = ['A', 'B', 'C', 'D'];

    ranked.forEach((player, index) => {
        const round = Math.floor(index / 6);
        const slot = index % 6;

        const teamIndex = round % 2 === 0
            ? slot
            : 5 - slot;

        teams[teamIndex].players.push({
            ...player,
            position: positions[round],
            rank: index + 1,
        });
    });

    return teams;
}
