'use client';

import { useMemo, useState } from 'react';
import {
  repositoryCategories,
  repositoryDocuments,
  repositoryYears,
} from '@/data/documents';

export default function RepositoryDocuments() {
  const [year, setYear] = useState<number>(repositoryYears[0] ?? 2026);
  const [query, setQuery] = useState('');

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
              onClick={() => setYear(item)}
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
            onChange={(e) => setQuery(e.target.value)}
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
                  <ul className="divide-y divide-stone-100">
                    {items.map((doc) => (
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
                            <p className="text-xs text-stone-400 truncate mt-0.5">
                              {doc.fileName}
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
                )}
              </div>
            </section>
          );
        })}
      </div>
    </div>
  );
}
