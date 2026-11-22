export type RoleSlug = 'admin' | 'librarian' | 'member';
export type UserStatus = 'active' | 'inactive' | 'suspended';
export type MembershipStatus = 'active' | 'inactive' | 'suspended' | 'expired';
export type CopyCondition = 'new' | 'good' | 'fair' | 'damaged' | 'lost';
export type CopyStatus = 'available' | 'borrowed' | 'reserved_hold' | 'maintenance' | 'lost' | 'archived';
export type BorrowingStatus = 'active' | 'returned' | 'overdue' | 'lost';
export type ReservationStatus = 'pending' | 'ready_for_pickup' | 'fulfilled' | 'cancelled' | 'expired';
export type FineReason = 'overdue' | 'damaged' | 'lost';
export type FineStatus = 'unpaid' | 'partially_paid' | 'paid' | 'waived';
export type PaymentMethod = 'cash' | 'card' | 'online' | 'bank_transfer';
export type PaymentStatus = 'completed' | 'voided';

export interface Permission {
  id: number;
  name: string;
  slug: string;
  module: string;
}

export interface Role {
  id: number;
  name: string;
  slug: RoleSlug;
  description?: string | null;
  permissions?: Array<Permission | string>;
}

export interface Member {
  id: number;
  user_id: number;
  member_number: string;
  student_id?: string | null;
  first_name: string;
  last_name: string;
  full_name: string;
  contact_number: string;
  address: string;
  course?: string | null;
  year_level?: string | null;
  membership_status: MembershipStatus;
  registered_at?: string | null;
  active_borrowings_count?: number;
  user?: {
    id: number;
    email: string;
    status: UserStatus;
  };
}

export interface User {
  id: number;
  name: string;
  email: string;
  status: UserStatus;
  role?: {
    id: number;
    name: string;
    slug: RoleSlug;
    permissions: string[];
  };
  member?: Member | null;
  created_at?: string;
  updated_at?: string;
}

export interface Category {
  id: number;
  name: string;
  description?: string | null;
  books_count?: number;
}

export interface Author {
  id: number;
  name: string;
  biography?: string | null;
  books_count?: number;
}

export interface Publisher {
  id: number;
  name: string;
  address?: string | null;
  contact_number?: string | null;
  email?: string | null;
  books_count?: number;
}

export interface BookCopy {
  id: number;
  book_id: number;
  accession_number: string;
  barcode?: string | null;
  condition: CopyCondition;
  status: CopyStatus;
  acquired_at?: string | null;
  notes?: string | null;
  book?: Book;
}

export interface Book {
  id: number;
  isbn?: string | null;
  title: string;
  description?: string | null;
  category_id: number;
  publisher_id?: number | null;
  publication_year?: number | null;
  edition?: string | null;
  language: string;
  archived_at?: string | null;
  category?: { id: number; name: string };
  publisher?: { id: number; name: string } | null;
  authors?: Array<{ id: number; name: string }>;
  total_copies_count?: number;
  available_copies_count?: number;
  copies?: BookCopy[];
}

export interface ReturnRecord {
  id: number;
  borrowing_id: number;
  processed_by: number;
  return_date: string;
  condition_on_return: CopyCondition;
  remarks?: string | null;
}

export interface Borrowing {
  id: number;
  member_id: number;
  copy_id: number;
  borrowed_by: number;
  borrow_date: string;
  due_date: string;
  status: BorrowingStatus;
  renewed_count: number;
  member?: Member;
  copy?: BookCopy;
  return_record?: ReturnRecord | null;
  fines?: Fine[];
}

export interface Reservation {
  id: number;
  member_id: number;
  book_id: number;
  fulfilled_copy_id?: number | null;
  reservation_date: string;
  expires_at?: string | null;
  status: ReservationStatus;
  queue_position: number;
  member?: Member;
  book?: Book;
  fulfilled_copy?: BookCopy | null;
}

export interface Payment {
  id: number;
  fine_id: number;
  amount: string;
  method: PaymentMethod;
  reference_number?: string | null;
  received_by: number;
  paid_at: string;
  status: PaymentStatus;
  voided_at?: string | null;
  voided_by?: number | null;
  void_reason?: string | null;
}

export interface AppNotification {
  id: string;
  category: string;
  title: string;
  message: string;
  data: Record<string, unknown>;
  read_at?: string | null;
  created_at: string;
}

export interface NotificationPaginatedResponse extends PaginatedResponse<AppNotification> {
  unread_count: number;
}

export interface Fine {
  id: number;
  borrowing_id: number;
  member_id: number;
  amount: string;
  paid_amount: string;
  remaining_balance: string;
  reason: FineReason;
  status: FineStatus;
  assessed_at: string;
  assessed_by?: number | null;
  waiver_remarks?: string | null;
  member?: Member;
  borrowing?: Borrowing;
  payments?: Payment[];
}

export interface AuditLog {
  id: number;
  actor_user_id?: number | null;
  action: string;
  subject_type: string;
  subject_id?: number | null;
  before_data?: Record<string, unknown> | null;
  after_data?: Record<string, unknown> | null;
  ip_address?: string | null;
  user_agent?: string | null;
  created_at: string;
  actor?: { id: number; name: string; email: string } | null;
}

export interface SystemSettingItem {
  id?: number;
  setting_key: string;
  setting_value: { value: string | number };
  description?: string | null;
}

export interface PaginationMeta {
  current_page: number;
  last_page: number;
  per_page: number;
  total: number;
}

export interface PaginatedResponse<T> {
  data: T[];
  meta?: PaginationMeta;
}

export interface NormalizedApiError extends Error {
  status?: number;
  errorCode?: string;
  validationErrors?: Record<string, string[]>;
  raw?: unknown;
}
