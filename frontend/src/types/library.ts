export type RoleSlug = 'admin' | 'librarian' | 'member' | (string & {});
export type UserStatus = 'active' | 'pending' | 'inactive' | 'suspended';
export type MembershipStatus = 'active' | 'pending' | 'inactive' | 'suspended' | 'expired' | 'rejected';
export type CopyCondition = 'new' | 'good' | 'fair' | 'damaged' | 'lost';
export type CopyStatus = 'available' | 'borrowed' | 'reserved_hold' | 'maintenance' | 'lost' | 'archived';
export type BorrowingStatus = 'active' | 'returned' | 'overdue' | 'lost';
export type ReservationStatus = 'pending' | 'ready_for_pickup' | 'fulfilled' | 'cancelled' | 'expired';
export type FineReason = 'overdue' | 'damaged' | 'lost';
export type FineStatus = 'unpaid' | 'partially_paid' | 'paid' | 'waived';
export type PaymentMethod = 'cash' | 'card' | 'online' | 'bank_transfer';
export type PaymentStatus = 'completed' | 'voided';
export type PaymentIntentStatus = 'pending' | 'completed' | 'failed' | 'expired';
export type PurchaseRequestStatus = 'pending' | 'approved' | 'ordered' | 'received' | 'rejected';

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
    email_verified_at?: string | null;
  };
}

export interface MemberSummary {
  member: Member;
  active_borrowings: Borrowing[];
  recent_borrowings: Borrowing[];
  reservations: Reservation[];
  fines: Fine[];
  unpaid_fines_total: string;
}

export interface UserPreferences {
  email_due_soon: boolean;
  email_reservations: boolean;
  email_purchase_requests: boolean;
  email_staff_alerts: boolean;
  desk_table_density: 'comfortable' | 'compact';
  desk_auto_focus_scanner: boolean;
  desk_auto_print_receipt: boolean;
}

export interface ActiveSession {
  id: number;
  name: string;
  is_current: boolean;
  last_used_at?: string | null;
  created_at?: string | null;
  expires_at?: string | null;
}

export interface SecurityActivityItem {
  id: number;
  action: string;
  ip_address?: string | null;
  user_agent?: string | null;
  created_at: string;
}

export interface SettingHistoryItem {
  id: number;
  action: string;
  actor?: { id: number; name: string; email: string } | null;
  before_data?: Record<string, unknown> | null;
  after_data?: Record<string, unknown> | null;
  created_at: string;
}

export interface User {
  id: number;
  name: string;
  email: string;
  email_verified?: boolean;
  email_verified_at?: string | null;
  status: UserStatus;
  preferences?: UserPreferences;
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
  active_books_count?: number;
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

export interface PublicBookCopy {
  id: number;
  status: CopyStatus;
}

export interface Book {
  id: number;
  isbn?: string | null;
  title: string;
  description?: string | null;
  category_id?: number;
  publisher_id?: number | null;
  publication_year?: number | null;
  edition?: string | null;
  language: string;
  cover_image_url?: string | null;
  archived_at?: string | null;
  category?: { id: number; name: string };
  publisher?: { id: number; name: string } | null;
  authors?: Array<{ id: number; name: string }>;
  total_copies_count?: number;
  available_copies_count?: number;
  copies?: BookCopy[];
  created_at?: string;
}

export interface PublicBook {
  id: number;
  isbn?: string | null;
  title: string;
  description?: string | null;
  publication_year?: number | null;
  edition?: string | null;
  language: string;
  cover_image_url?: string | null;
  category?: { id: number; name: string };
  publisher?: { id: number; name: string } | null;
  authors?: Array<{ id: number; name: string }>;
  total_copies_count?: number;
  available_copies_count?: number;
  copies?: PublicBookCopy[];
  created_at?: string;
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
  estimated_overdue_fine?: string;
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

export interface PaymentIntent {
  id: number;
  fine_id: number;
  member_id: number;
  driver: string;
  external_reference: string;
  idempotency_key: string;
  amount: string;
  currency: string;
  status: PaymentIntentStatus;
  checkout_url?: string | null;
  simulator_enabled?: boolean;
  payment_id?: number | null;
  completed_at?: string | null;
  payment?: Payment | null;
  fine?: Fine | null;
  created_at?: string;
}

export interface PurchaseRequest {
  id: number;
  requested_by_user_id: number;
  member_id?: number | null;
  title: string;
  author?: string | null;
  isbn?: string | null;
  publisher?: string | null;
  publication_year?: number | null;
  estimated_price?: string | null;
  justification?: string | null;
  status: PurchaseRequestStatus;
  reviewed_by?: number | null;
  review_notes?: string | null;
  reviewed_at?: string | null;
  created_book_id?: number | null;
  requester?: { id: number; name: string; email: string };
  reviewer?: { id: number; name: string } | null;
  created_book?: { id: number; title: string; isbn?: string | null } | null;
  created_at?: string;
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
  id?: number | null;
  setting_key: string;
  setting_value: { value: string | number | boolean };
  default_value?: string | number | boolean;
  description?: string | null;
  updated_at?: string | null;
}

export interface SettingsResponse {
  data: SystemSettingItem[];
  meta?: {
    mail_mailer?: string;
    mail_from_address?: string;
    mail_from_name?: string;
  };
}

export interface PublicPoliciesPayload {
  policies: {
    max_active_loans: number;
    loan_duration_days: number;
    max_renewals: number;
    renewal_duration_days: number;
    daily_fine_rate: string;
    fine_grace_period_days: number;
    max_unpaid_fine_threshold: string;
    reservation_hold_hours: number;
    max_active_reservations: number;
    due_soon_reminder_hours?: number;
    hold_expiring_reminder_hours?: number;
    allow_public_registration?: boolean;
    currency_code: string;
    currency_symbol: string;
  };
  library: {
    library_name: string;
    tagline: string;
    opening_hours: string;
    contact_email: string;
    contact_phone: string;
    address: string;
  };
  stats: {
    total_titles: number;
    available_copies: number;
    total_categories: number;
  };
}

export interface AnalyticsSummary {
  monthly_trends: Array<{
    month: string;
    label: string;
    borrowings: number;
    returns: number;
    collections: number;
  }>;
  top_borrowed_books: Array<{
    book_id: number;
    title: string;
    borrowings_count: number;
  }>;
  inventory_by_status: Array<{
    status: string;
    label: string;
    count: number;
  }>;
  books_by_category: Array<{
    category_id: number;
    name: string;
    books_count: number;
  }>;
  finance_breakdown: {
    collected_total: string;
    outstanding_total: string;
    waived_total: string;
  };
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

export interface PendingCounts {
  pending_members: number;
  pending_verified_members: number;
  pending_purchase_requests: number;
}

export interface NormalizedApiError extends Error {
  status?: number;
  errorCode?: string;
  validationErrors?: Record<string, string[]>;
  raw?: unknown;
}
