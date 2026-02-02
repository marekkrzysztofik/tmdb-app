##  Uruchomienie projektu

### Wymagania
- Docker + Docker Compose

---

## 1) Konfiguracja środowiska (.env)

Otwórz terminal w katalogu projektu i skopiuj plik środowiskowy:

    cp .env.example .env

Ustaw klucz API do TMDB w pliku `.env`:

    TMDB_API_KEY=twoj_klucz_api


## 2) Uruchomienie aplikacji (Docker)
Otwórz aplikację Docker Desktop

Otwórz terminal w katalogu projektu, zbuduj i uruchom kontenery komendą:

    docker compose up --build


Queue worker włączy się automatycznie a aplikacja będzie dostępna pod adresem:

    http://127.0.0.1:8000

Dla uproszczenia uruchomienia projektu w środowisku developerskim, `start.sh` startuje jednocześnie:
- serwer aplikacji (`php artisan serve`)
- worker kolejki (`php artisan queue:work`)

W środowisku produkcyjnym web i worker powinny działać jako osobne procesy/usługi.

## 3) Synchronizacja danych z TMDB

Otwórz nowy terminal w katalogu projektu i uruchom komendę:

    docker compose exec app php artisan tmdb:sync

Komenda pobierze dane z API TMDB i zapisze je do bazy danych.


---


## 4) Livewire – lista filmów 

Na stronie głównej (`/`) dostępny jest komponent Livewire:
- lista filmów z paginacją
- przełączanie języka (locale)
- obsługa query string

---

##  Endpointy API


API zwraca dane w języku określonym przez nagłówek `Accept-Language` (`pl`, `en`, `de`).  
Jeśli nagłówek nie jest podany lub zawiera nieobsługiwany język, używany jest domyślny locale: `en`.

---

### Genres

| Metoda | Endpoint | Opis |
|------|---------|------|
| GET | `/api/genres` | Zwraca listę wszystkich gatunków. Nazwy gatunków są zwracane w aktualnym locale. |
| GET | `/api/genres/{genre}` | Zwraca szczegóły pojedynczego gatunku na podstawie jego ID. |

---


### Movies

| Metoda | Endpoint | Opis |
|------|---------|------|
| GET | `/api/movies` | Zwraca paginowaną listę filmów posortowaną według ID. Dane zawierają zlokalizowane tytuły i opisy oraz listę przypisanych gatunków z tłumaczeniami. |
| GET | `/api/movies/{movie}` | Zwraca szczegóły pojedynczego filmu na podstawie jego ID wraz z listą gatunków i ich tłumaczeniami. |


---


### Series

| Metoda | Endpoint | Opis |
|------|---------|------|
| GET | `/api/series` | Zwraca paginowaną listę seriali posortowaną według ID. Dane zawierają zlokalizowane tytuły i opisy oraz listę przypisanych gatunków z tłumaczeniami. |
| GET | `/api/series/{serie}` | Zwraca szczegóły pojedynczego serialu na podstawie jego ID wraz z listą gatunków i ich tłumaczeniami. |


---
### Parametry paginacji

Endpointy listujące obsługują standardową paginację Laravel.

| Parametr | Typ | Domyślna wartość | Opis |
|--------|-----|------------------|------|
| `page` | integer | `1` | Numer strony wyników |
| `per_page` | integer | `15` | Liczba elementów na stronie (maksymalnie `50`) |


---
## Testy
Testy mogą być uruchamiane lokalnie bez Dockera, przy użyciu `php artisan test` (wymagany `composer install`).

