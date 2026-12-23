'use client';

import { useCallback, useEffect, useMemo, useRef, useState } from 'react';
import {
  repositoryCategories,
  repositoryDocuments,
  repositoryYears,
  type RepositoryDocument,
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
  const [previewDoc, setPreviewDoc] = useState<RepositoryDocument | null>(null);
  const [previewLoading, setPreviewLoading] = useState(false);
  const [previewError, setPreviewError] = useState<string | null>(null);
  const docxContainerRef = useRef<HTMLDivElement | null>(null);
  const docxScrollRef = useRef<HTMLDivElement | null>(null);

  const closePreview = useCallback(() => {
    setPreviewDoc(null);
    setPreviewLoading(false);
    setPreviewError(null);
  }, []);

  const openPreview = (doc: RepositoryDocument) => {
    setPreviewError(null);
    setPreviewLoading(doc.type === 'DOCX');
    setPreviewDoc(doc);
  };

  useEffect(() => {
    if (!previewDoc) return;
    const previousOverflow = document.body.style.overflow;
    document.body.style.overflow = 'hidden';
    const onKeyDown = (event: KeyboardEvent) => {
      if (event.key === 'Escape') closePreview();
    };
    window.addEventListener('keydown', onKeyDown);
    return () => {
      document.body.style.overflow = previousOverflow;
      window.removeEventListener('keydown', onKeyDown);
    };
  }, [previewDoc, closePreview]);

  useEffect(() => {
    if (!previewDoc || previewDoc.type !== 'DOCX') return;
    const container = docxContainerRef.current;
    if (!container) return;
    let cancelled = false;
    container.innerHTML = '';
    if (docxScrollRef.current) docxScrollRef.current.scrollTop = 0;
    setPreviewLoading(true);
    setPreviewError(null);

    (async () => {
      try {
        const response = await fetch(previewDoc.url);
        if (!response.ok) throw new Error(`HTTP ${response.status}`);
        const blob = await response.blob();
        const { renderAsync } = await import('docx-preview');
        if (cancelled || !docxContainerRef.current) return;
        await renderAsync(blob, docxContainerRef.current, undefined, {
          inWrapper: true,
          breakPages: true,
          ignoreLastRenderedPageBreak: true,
        });
        if (!cancelled) {
          requestAnimationFrame(() => {
            if (!cancelled && docxScrollRef.current) docxScrollRef.current.scrollTop = 0;
          });
        }
      } catch {
        if (!cancelled) {
          setPreviewError('Preview dokumen gagal dimuat. Silakan gunakan tombol Unduh.');
        }
      } finally {
        if (!cancelled) setPreviewLoading(false);
      }
    })();

    return () => {
      cancelled = true;
    };
  }, [previewDoc]);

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
                        <div className="flex items-center gap-2 shrink-0">
                          <button
                            type="button"
                            onClick={() => openPreview(doc)}
                            className="inline-flex items-center justify-center gap-1.5 px-3.5 py-2 bg-white border border-gold/40 text-[#8C6718] font-bold rounded-xl hover:bg-gold/10 hover:border-gold hover:shadow-md transition-all text-xs uppercase tracking-wider shadow-sm shrink-0"
                          >
                            <ion-icon name="eye-outline" class="text-base"></ion-icon>
                            Preview
                          </button>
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
                        </div>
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

      {/* Modal preview dokumen */}
      {previewDoc && (
        <div
          className="fixed inset-0 z-[100] flex items-center justify-center bg-stone-900/60 backdrop-blur-sm p-3 md:p-6"
          role="dialog"
          aria-modal="true"
          aria-label={`Preview ${previewDoc.title}`}
          onClick={(event) => {
            if (event.target === event.currentTarget) closePreview();
          }}
        >
          <div className="flex h-[90dvh] w-full max-w-7xl flex-col overflow-hidden rounded-3xl bg-white shadow-2xl">
            <header className="flex items-start justify-between gap-4 border-b border-stone-200 bg-[#F5EFE6] px-5 py-4 md:px-6">
              <div className="min-w-0">
                <div className="flex items-center gap-2">
                  <span className="rounded-md border border-gold/30 bg-gold/15 px-2 py-0.5 text-[10px] font-bold uppercase tracking-wider text-[#8C6718] shrink-0">
                    {previewDoc.type}
                  </span>
                  <span className="truncate text-xs text-stone-500">{previewDoc.category}</span>
                </div>
                <h3 className="mt-1 truncate font-heading text-base font-bold text-stone-900 md:text-lg">
                  {previewDoc.title}
                </h3>
                <p className="mt-0.5 truncate text-xs text-stone-400">{previewDoc.fileName}</p>
              </div>
              <div className="flex items-center gap-2 shrink-0">
                {previewDoc.type === 'PDF' && (
                  <a
                    href={previewDoc.url}
                    target="_blank"
                    rel="noopener noreferrer"
                    className="inline-flex items-center gap-1.5 rounded-xl border border-stone-200 bg-white px-3 py-2 text-xs font-semibold text-stone-600 transition-all hover:border-gold hover:text-gold"
                  >
                    <ion-icon name="open-outline" class="text-base"></ion-icon>
                    <span className="hidden sm:inline">Tab Baru</span>
                  </a>
                )}
                <button
                  type="button"
                  onClick={closePreview}
                  aria-label="Tutup preview"
                  className="grid h-9 w-9 place-items-center rounded-xl border border-stone-200 bg-white text-stone-500 transition-all hover:border-stone-300 hover:text-stone-800"
                >
                  <ion-icon name="close-outline" class="text-xl"></ion-icon>
                </button>
              </div>
            </header>

            {previewDoc.type === 'PDF' ? (
              <iframe
                key={previewDoc.url}
                src={previewDoc.url}
                title={`Preview ${previewDoc.title}`}
                className="min-h-0 w-full flex-1 bg-stone-100"
              />
            ) : (
              <div
                ref={docxScrollRef}
                className="relative min-h-0 flex-1 overflow-auto bg-stone-100"
              >
                {previewLoading && (
                  <div className="absolute inset-0 z-10 grid place-items-center bg-stone-100/90">
                    <div className="flex flex-col items-center gap-3 text-xs font-semibold uppercase tracking-wider text-stone-500">
                      <span className="h-8 w-8 animate-spin rounded-full border-2 border-gold border-t-transparent"></span>
                      Memuat preview...
                    </div>
                  </div>
                )}
                {previewError && (
                  <div className="grid h-full place-items-center p-6 text-center">
                    <div>
                      <ion-icon name="alert-circle-outline" class="text-4xl text-red-400"></ion-icon>
                      <p className="mt-3 text-sm text-stone-600">{previewError}</p>
                      <a
                        href={previewDoc.url}
                        download={previewDoc.fileName}
                        className="mt-4 inline-flex items-center justify-center gap-2 rounded-xl bg-gradient-to-r from-gold to-gold-hover px-4 py-2 text-xs font-bold uppercase tracking-wider text-white shadow-sm transition-all hover:shadow-lg"
                      >
                        <ion-icon name="download-outline" class="text-base"></ion-icon>
                        Unduh Dokumen
                      </a>
                    </div>
                  </div>
                )}
                <div
                  ref={docxContainerRef}
                  className={`docx-preview min-h-full p-4 md:p-6 ${previewError ? 'hidden' : ''}`}
                />
              </div>
            )}
          </div>
        </div>
      )}
    </div>
  );
}
