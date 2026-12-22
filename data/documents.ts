export const repositoryCategories = [
  'Kurikulum, Pedoman dan Renstra',
  'SK & Surat Tugas',
  'MOU',
  'Sertifikat Akreditasi',
  'Laporan',
  'RPS S1 MPI',
] as const;

export type RepositoryCategory = (typeof repositoryCategories)[number];

export interface RepositoryDocument {
  title: string;
  fileName: string;
  url: string;
  year: number;
  category: RepositoryCategory;
}

type RepositorySource = Omit<RepositoryDocument, 'url'>;

// Daftar dokumen repository.
// Cara menambah: simpan PDF di public/documents, lalu tambahkan entri di sini
// dengan fileName yang sama persis dengan nama file.
const source: RepositorySource[] = [
  // Contoh:
  // {
  //   year: 2026,
  //   category: 'Kurikulum, Pedoman dan Renstra',
  //   title: 'Pedoman Akademik 2026',
  //   fileName: 'pedoman-akademik-2026.pdf',
  // },
];

export const repositoryDocuments: RepositoryDocument[] = source.map((item) => ({
  ...item,
  url: `/documents/${encodeURIComponent(item.fileName)}`,
}));

// Tahun tersedia di filter. 2026 selalu tampil meski belum ada dokumen.
export const repositoryYears: number[] = Array.from(
  new Set([2026, ...source.map((item) => item.year)])
).sort((a, b) => b - a);
