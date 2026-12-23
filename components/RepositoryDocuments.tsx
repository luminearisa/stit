'use client';

import { useMemo, useState } from 'react';
import {
  repositoryCategories,
  repositoryDocuments,
  repositoryYears,
} from '@/data/documents';

const PAGE_SIZE = 5;

/** Nomor halaman ringkas: 1 … 4 5 6 … 10 */
function pageList(current: number, total: number): (number | '…')[] {
  if (total <= 7) {
    return Array.from({ length: total }, (_, i) => i + 1);
  }

  const wanted = new Set<number>([1, total, current, current - 1, current + 1]);
  if (current <= 3) [2, 3, 4].forEach((p) => wanted.add(p));
  if (current >= total - 2) [total - 1, total - 2, total - 3].forEach((p) => wanted.add(p));

  const sorted = [...wanted].filter((p) => p >= 1 && p <= total).sort((a, b) => a - b);
  const result: (number | '…')[] = [];
  sorted.forEach((p, i) => {
    if (i > 0 && p - sorted[i - 1] > 1) result.push('…');
    result.push(p);
  });
  return result;
}

export default function RepositoryDocuments() {
  const [year, setYear] = useState<number>(repositoryYears[0] ?? 2026);
  const [query, setQuery] = useState('');
  const [pages, setPages] = useState<Record<string, number>>({});

  const changeYear = (value: number) => {
    setYear(value);
    setPages({});
  };

  const changeQuery = (value: string) => {
    setQuery(value);
    setPages({});
  };

  const goToPage = (category: string, page: number, totalPages: number) => {
    if (page < 1 || page > totalPages) return;
    setPages((prev) => ({ ...prev, [category]: page }));
  };

  const documents = useMemo(() => {
    const q = query.trim().toLowerCase();
    return repositoryDocuments.filter(
      (doc) =>
        doc.year === year &&
        (!q ||
          doc.title.toLowerCase().includes(q) ||
          doc.fileName.toLowerCase().includes(q))
    );
  }, [year, query]);

  return (
    <div className="w-full">
      {/* Filter tahun + pencarian */}
      <div className="mb-8 flex flex-col gap-4 md:flex-row md:items-center md:justify-between">
        <div className="flex items-center gap-2" role="group" aria-label="Filter tahun">
          <span className="mr-1 text-xs font-bold uppercase tracking-widest text-stone-500">
            Tahun
          </span>
          {repositoryYears.map((item) => (
            <button
              key={item}
              type="button"
              onClick={() => changeYear(item)}
              aria-pressed={year === item}
              className={`px-5 py-2.5 rounded-2xl text-sm font-bold transition-all ${
                year === item
                  ? 'bg-gradient-to-r from-gold to-gold-hover text-white shadow-md shadow-gold/25'
                  : 'bg-white border border-stone-200 text-stone-600 hover:border-gold hover:text-gold'
              }`}
            >
              {item}
            </button>
          ))}
        </div>

        <div className="relative w-full md:max-w-xs">
          <ion-icon
            name="search-outline"
            class="absolute left-4 top-1/2 -translate-y-1/2 text-stone-400 text-lg pointer-events-none"
          />
          <input
            type="text"
            value={query}
            onChange={(e) => changeQuery(e.target.value)}
            placeholder="Cari dokumen..."
            aria-label="Cari dokumen"
            className="w-full pl-11 pr-4 py-3 rounded-2xl border border-stone-200 bg-white text-stone-700 placeholder-stone-400 focus:outline-none focus:ring-2 focus:ring-gold/40 focus:border-gold transition-all shadow-sm"
          />
        </div>
      </div>

      {/* Ringkasan */}
      <p className="mb-6 text-sm text-stone-500">
        <span className="font-semibold text-stone-700">{documents.length}</span> dokumen pada
        tahun <span className="font-semibold text-stone-700">{year}</span>
        {query.trim() && (
          <> untuk pencarian &quot;{query.trim()}&quot;</>
        )}
      </p>

      {/* Kategori */}
      <div className="space-y-6">
        {repositoryCategories.map((category, index) => {
          const items = documents.filter((doc) => doc.category === category);
          const totalPages = Math.max(1, Math.ceil(items.length / PAGE_SIZE));
          const currentPage = Math.min(Math.max(pages[category] ?? 1, 1), totalPages);
          const startIndex = (currentPage - 1) * PAGE_SIZE;
          const pageItems = items.slice(startIndex, startIndex + PAGE_SIZE);

          return (
            <section
              key={category}
              className="bg-white border border-stone-200 rounded-3xl shadow-sm overflow-hidden"
            >
              <header className="flex items-center justify-between gap-4 px-5 md:px-6 py-4 bg-[#F5EFE6] border-b border-stone-200">
                <h2 className="flex items-center gap-3 text-sm md:text-base font-bold text-stone-800">
                  <span className="w-8 h-8 rounded-xl bg-gold/15 border border-gold/30 text-[#8C6718] grid place-items-center text-xs shrink-0">
                    {index + 1}
                  </span>
                  {category}
                </h2>
                <span className="text-xs font-semibold text-stone-500 shrink-0">
                  {items.length} file
                </span>
              </header>

              <div className="p-5 md:p-6">
                {items.length === 0 ? (
                  <p className="text-sm text-stone-400">
                    Belum ada dokumen pada kategori ini.
                  </p>
                ) : (
                  <>
                  <ul className="divide-y divide-stone-100">
                    {pageItems.map((doc) => (
                      <li
                        key={doc.url}
                        className="flex flex-col sm:flex-row sm:items-center justify-between gap-3 py-3 first:pt-0 last:pb-0"
                      >
                        <div className="flex items-center gap-3 min-w-0">
                          <div className="bg-gold/15 w-9 h-9 rounded-xl flex items-center justify-center shrink-0 border border-gold/30">
                            <ion-icon
                              name="document-text-outline"
                              class="text-lg text-gold"
                            ></ion-icon>
                          </div>
                          <div className="min-w-0">
                            <p className="text-sm md:text-base font-semibold text-stone-800 leading-snug">
                              {doc.title}
                            </p>
                            <p className="text-xs text-stone-400 mt-0.5 flex items-center gap-2 min-w-0">
                              <span className="truncate">{doc.fileName}</span>
                              <span className="shrink-0 rounded-md border border-stone-200 bg-stone-50 px-1.5 py-0.5 text-[10px] font-bold uppercase tracking-wide text-stone-500">
                                {doc.type}
                              </span>
                            </p>
                          </div>
                        </div>
                        <a
                          href={doc.url}
                          download={doc.fileName}
                          target="_blank"
                          rel="noopener noreferrer"
                          className="inline-flex items-center justify-center gap-2 px-4 py-2 bg-gradient-to-r from-gold to-gold-hover text-white font-bold rounded-xl hover:shadow-lg hover:shadow-gold/30 hover:scale-105 transition-all text-xs uppercase tracking-wider shadow-sm shrink-0"
                        >
                          <ion-icon name="download-outline" class="text-base"></ion-icon>
                          Unduh
                        </a>
                      </li>
                    ))}
                  </ul>
                  {totalPages > 1 && (
                    <div className="mt-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3 border-t border-stone-100 pt-4">
                      <p className="text-xs text-stone-500">
                        Menampilkan {startIndex + 1}–{Math.min(startIndex + PAGE_SIZE, items.length)} dari {items.length} dokumen
                      </p>
                      <div className="flex items-center gap-1">
                        <button
                          type="button"
                          onClick={() => goToPage(category, currentPage - 1, totalPages)}
                          disabled={currentPage <= 1}
                          aria-label="Halaman sebelumnya"
                          className="w-8 h-8 rounded-lg border border-stone-200 bg-white text-stone-600 hover:border-gold hover:text-gold transition-all disabled:opacity-40 disabled:cursor-not-allowed disabled:hover:border-stone-200 disabled:hover:text-stone-600 grid place-items-center"
                        >
                          <ion-icon name="chevron-back-outline" class="text-base"></ion-icon>
                        </button>
                        {pageList(currentPage, totalPages).map((p, i) =>
                          p === '…' ? (
                            <span key={`gap-${i}`} className="px-1 text-xs text-stone-400">…</span>
                          ) : (
                            <button
                              key={p}
                              type="button"
                              onClick={() => goToPage(category, p, totalPages)}
                              aria-current={p === currentPage ? 'page' : undefined}
                              className={`w-8 h-8 rounded-lg text-xs font-semibold transition-all ${
                                p === currentPage
                                  ? 'bg-gradient-to-r from-gold to-gold-hover text-white shadow-md'
                                  : 'bg-white border border-stone-200 text-stone-600 hover:border-gold hover:text-gold'
                              }`}
                            >
                              {p}
                            </button>
                          )
                        )}
                        <button
                          type="button"
                          onClick={() => goToPage(category, currentPage + 1, totalPages)}
                          disabled={currentPage >= totalPages}
                          aria-label="Halaman berikutnya"
                          className="w-8 h-8 rounded-lg border border-stone-200 bg-white text-stone-600 hover:border-gold hover:text-gold transition-all disabled:opacity-40 disabled:cursor-not-allowed disabled:hover:border-stone-200 disabled:hover:text-stone-600 grid place-items-center"
                        >
                          <ion-icon name="chevron-forward-outline" class="text-base"></ion-icon>
                        </button>
                      </div>
                    </div>
                  )}
                  </>
                )}
              </div>
            </section>
          );
        })}
      </div>
    </div>
  );
}
