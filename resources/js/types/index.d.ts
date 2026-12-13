// types/inertia.d.ts
import type { LucideIcon } from "lucide-vue-next"
import type { Config } from "ziggy-js"

/**
 * Authenticated user model
 */
export interface AuthUser {
  id: number
  name: string
  email: string
  student_class_id: number
  role: string | null
}

/**
 * Auth wrapper
 */
export interface Auth {
  user: AuthUser | null
}

/**
 * Breadcrumb item type
 */
export interface BreadcrumbItem {
  title: string
  href: string
}
export type BreadcrumbItemType = BreadcrumbItem

/**
 * Navigation item type
 */
export interface NavItem {
  title: string
  href: string
  icon?: LucideIcon
  isActive?: boolean
}

/**
 * Generic App Page Props (default props sent by Inertia + extra)
 */
export type AppPageProps<
  T extends Record<string, unknown> = Record<string, unknown>
> = T & {
  name: string
  quote: { message: string; author: string }
  auth: Auth
  ziggy: Config & { location: string }
  sidebarOpen: boolean
  student?: StudentType | null
  flash?: {
    success?: string
    msg_currentpassword?: string
    errors?: Record<string, string[]>
  }
}

/**
 * User entity
 */
export interface User {
  id: number
  name: string
  email: string
  avatar?: string
  email_verified_at: string | null
  created_at: string
  updated_at: string
}

/**
 * PageProps for Inertia
 */
export interface PageProps {
  auth: {
    user: {
      id: number
      name: string
      email: string
      role: { name: string } | { name: string }[] // supports single or multiple roles
    } | null
  }
  flash: {
    success?: string
    error?: string
  }
}
