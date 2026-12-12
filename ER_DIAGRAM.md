# Entity-Relationship (ER) Diagram — AssignTrack

This document outlines the relational database design for **AssignTrack** (`assigntrack` database in MySQL), covering all 5 core tables, primary keys, foreign keys, cardinality (`1-to-Many`), and referential actions.

## Mermaid ER Diagram

```mermaid
erDiagram
    USERS ||--o{ COURSES : "owns (1:N)"
    USERS ||--o{ CATEGORIES : "owns (1:N)"
    USERS ||--o{ ASSIGNMENTS : "owns (1:N)"
    USERS ||--o{ ACTIVITY_LOGS : "performs (1:N)"
    COURSES ||--o{ ASSIGNMENTS : "groups (1:N)"
    CATEGORIES ||--o{ ASSIGNMENTS : "classifies (1:N)"

    USERS {
        int id PK
        varchar name
        varchar email UK
        varchar password
        varchar role
        timestamp created_at
        timestamp updated_at
    }

    COURSES {
        int id PK
        int user_id FK
        varchar code
        varchar title
        varchar instructor
        varchar semester
        timestamp created_at
    }

    CATEGORIES {
        int id PK
        int user_id FK
        varchar name
        varchar color
        timestamp created_at
    }

    ASSIGNMENTS {
        int id PK
        int user_id FK
        int course_id FK
        int category_id FK
        varchar title
        text description
        datetime due_date
        varchar priority
        varchar status
        timestamp created_at
        timestamp updated_at
    }

    ACTIVITY_LOGS {
        int id PK
        int user_id FK
        varchar action
        varchar entity_type
        int entity_id
        text details
        timestamp created_at
    }