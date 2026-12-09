import type { ReactNode } from 'react';

// Setiap grafik punya padanan tabel untuk pembaca layar dan pengguna yang butuh angka persis.
export function TableDetails({ summary, children }: { summary: string; children: ReactNode }) {
    return (
        <details className="group mt-3 text-sm">
            <summary className="cursor-pointer text-muted-foreground select-none hover:text-foreground">{summary}</summary>
            <div className="mt-2">{children}</div>
        </details>
    );
}