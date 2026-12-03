export type BoardSummary = {
    id: number;
    name: string;
    description: string | null;
    columns_count: number;
    cards_count: number;
    created_at: string | null;
    updated_at: string | null;
};

export type BoardCard = {
    id: number;
    title: string;
    description: string | null;
    position: number;
    board_column_id: number;
    archived_at: string | null;
    created_at: string | null;
    updated_at: string | null;
};

export type BoardColumn = {
    id: number;
    name: string;
    position: number;
    cards: BoardCard[];
};

export type BoardDetail = {
    id: number;
    name: string;
    description: string | null;
    columns: BoardColumn[];
};

export type CardActivity = {
    id: number;
    action: string;
    properties: Record<string, unknown> | null;
    created_at: string | null;
    user: {
        id: number;
        name: string;
    };
};

export type SelectedCard = {
    id: number;
    title: string;
    description: string | null;
    position: number;
    board_column_id: number;
    column_name: string;
    archived_at: string | null;
    created_at: string | null;
    updated_at: string | null;
    activities: CardActivity[];
};
