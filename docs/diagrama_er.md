# Diagrama entidad-relación

Modelo relacional implementado con **migraciones de Laravel** sobre **SQLite** (4 entidades principales).
El **Usuario** (`users`, quien inicia sesión y administra) y el **Peleador** (`peleadores`, quien participa en el torneo) son entidades distintas.

```mermaid
erDiagram
    USERS {
        bigint id PK
        varchar nombre
        varchar email UK "correo único (minúsculas)"
        varchar password "hash bcrypt, nunca texto plano"
        boolean is_admin "permisos de administración"
        boolean is_active "estado de la cuenta"
        varchar remember_token
        datetime created_at
        datetime updated_at
    }
    PELEADORES {
        bigint id PK
        varchar nombre
        varchar alias UK "único sin distinguir mayúsculas"
        varchar procedencia "universo o planeta"
        varchar raza
        int edad "mayor que 0"
        varchar categoria "ligero | medio | pesado | libre"
        varchar experiencia "principiante | intermedio | avanzado | maestro"
        varchar estado "activo | inactivo"
        varchar imagen "nullable, archivo subido"
        datetime creado_en
        datetime actualizado_en
    }
    DUELOS {
        bigint id PK
        bigint peleador_1_id FK "RESTRICT"
        bigint peleador_2_id FK "RESTRICT, distinto de peleador_1"
        date fecha
        time hora "zona America/Mexico_City"
        varchar arena
        varchar ronda
        varchar estado "programado | en_curso | finalizado | cancelado"
        bigint creado_por_id FK "SET NULL, auditoría"
        datetime creado_en
        datetime actualizado_en
    }
    RESULTADOS {
        bigint id PK
        bigint duelo_id FK,UK "uno a uno, RESTRICT"
        bigint ganador_id FK "RESTRICT, uno de los dos contendientes"
        varchar tipo_victoria "rendicion | nocaut | decision"
        int duracion_minutos "mayor que 0"
        text observaciones
        bigint registrado_por_id FK "SET NULL, auditoría"
        datetime fecha_registro "auditoría"
        datetime actualizado_en
    }

    PELEADORES ||--o{ DUELOS : "peleador 1"
    PELEADORES ||--o{ DUELOS : "peleador 2"
    DUELOS ||--o| RESULTADOS : "tiene 0 o 1"
    PELEADORES ||--o{ RESULTADOS : "gana"
    USERS ||--o{ DUELOS : "programa"
    USERS ||--o{ RESULTADOS : "registra"
```

## Cardinalidades y reglas

| Relación | Cardinalidad | Garantía |
|---|---|---|
| Peleador → Duelo (como 1 y como 2) | 1 : N (dos FK) | `restrictOnDelete()`: no se borra un peleador con duelos |
| Duelo → Resultado | 1 : 0..1 | `UNIQUE(resultados.duelo_id)` + `restrictOnDelete()` |
| Resultado → Peleador (ganador) | N : 1 | `restrictOnDelete()`; además un *trigger* exige que sea `peleador_1` o `peleador_2` del duelo |
| Usuario → Duelo / Resultado | 1 : N (auditoría) | `nullOnDelete()`; no hay relación Usuario–Peleador |

Reglas que la **base de datos** hace cumplir (además de FormRequests y lógica de modelo), creadas en las migraciones para SQLite:
- Índice único `peleadores_alias_unico_ci` sobre `lower(alias)`.
- Triggers `*_validar_insert/update`: `edad > 0`, catálogos válidos de categoría/experiencia/estado, peleadores distintos en un duelo, estado de duelo válido,
  `duracion_minutos > 0`, tipo de victoria válido y ganador ∈ {peleador_1, peleador_2} del duelo.
- Índices: `peleadores(estado)`, `peleadores(raza)`, `duelos(fecha, hora)`, `duelos(estado)`, `resultados(tipo_victoria)`.
