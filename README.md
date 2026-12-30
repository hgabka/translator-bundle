# hgabka/translator-bundle

Adatbázisban tárolt fordítások Sonata adminnal. A Symfony `Translator` osztályát nem cseréli le: egy `database` loadert ad hozzá, ezért az adatbázis szövegei felülírják a fájlokban lévőket, ami nincs az adatbázisban, azt a fájlok adják.

- Sonata admin: lista nyelvenként egy oszloppal, **szerkesztés a listában**, szűrők (domain, kulcs, szöveg, hiányzó fordítás), nyelvenként tabos űrlap (a2lix)
- Import fájlokból (`translations/` és beállított bundle-ök), CSV és XLSX export és import
- Cache karbantartás: automatikus ürítés mentéskor, parancs és admin gomb
- Toolbar panel: az oldalon használt és hiányzó kulcsok, szerkesztő linkkel (debug módban)

## Telepítés

```bash
composer require hgabka/translator-bundle
```

A bundle a `config/bundles.php`-ba kerül (`Hgabka\TranslatorBundle\HgabkaTranslatorBundle`), a Doctrine mappinget magától regisztrálja. Utána migráció a `hg_translator_translation` és `hg_translator_value` táblákra:

```bash
bin/console doctrine:migrations:diff
bin/console doctrine:migrations:migrate
```

A `createdAt` / `updatedAt` mezőket a Gedmo timestampable tölti, ezért a projektben be kell kapcsolni (enélkül új kulcs nem menthető):

```yaml
stof_doctrine_extensions:
    orm:
        default:
            timestampable: true
```

Szükséges még: `hgabka/utils-bundle`, `stof/doctrine-extensions-bundle`, `hgabka/doctrine-translatable-bundle`, `a2lix/translation-form-bundle`, Sonata admin.

## Konfiguráció

```yaml
hgabka_translator:
    locales: [hu, en]        # üres: a "requiredlocales" paraméter ("hu|en" is jó), azután az alapnyelv
    list:
        default_locales: []  # a listában alapból látszó nyelvoszlopok; üres: 3 nyelvig mind, utána az első 3
    domains:                 # domain: címke (fordítási kulcs), alapból csak a messages
        messages: app.translator.domain.frontend
        admin: app.translator.domain.admin
    cache:
        pool: cache.app      # a DB katalógusok cache pool-ja
        ttl: null            # másodperc; null: törlésig
    import:
        bundles: []          # a projekt translations/ mappáján túl ezeknek a bundle-öknek a fordításait is importálja
```

### Domainek

A szerkesztő az űrlapon a konfigurált domainek közül választ (legördülő), nem írhat be szabad szöveget. A címke a `messages` domain fordítási kulcsa, ezért nyelvenként fordítható (az űrlapon, a szűrőben és a listában is a lefordított név látszik; ha a kulcshoz nincs fordítás, a kulcs jelenik meg). Alapból a bundle saját `hg_translator.domain.messages` kulcsát használja. Ha csak egy domain van (az alapértelmezett `messages`), az űrlap csak kiírja, a lista szűrője is ehhez igazodik. Új kulcs az első konfigurált domainnel indul.

Ha egy meglévő kulcs olyan domainben van, ami már nincs a konfigban (pl. régi import), az az érték megmarad választhatóként, így a rekord továbbra is szerkeszthető.

Az import (fájlokból és CSV) **csak a konfigurált domainekbe** ír, a többi sort kihagyja, ezért a projekt `translations/` mappájából nem kerül be például a `validators` vagy a `security` domain, hacsak fel nem veszed.

> A Sonata az admin saját feliratait (breadcrumb, címkék, gombok) az admin `translation_domain`-jében, vagyis a `messages`-ben fordítja. Ha ezeket a feliratokat az adatbázisból akarod felülírni, a rekord domainje `messages` legyen.

### Nyelvek a listában

Három nyelvig a lista minden nyelvhez külön oszlopot mutat. Háromnál több nyelvnél a lista fölött egy „Látható nyelvek” választó jelenik meg: a kiválasztott nyelvek oszlopai látszanak, a választást a böngésző megjegyzi (nem kell semmit menteni). Az alapértelmezett látható oszlopokat a `list.default_locales` állítja, ennek hiányában az első 3 nyelv. A „hiányzó fordítás” szűrő és a CSV export a rejtett nyelvekre is működik.

### Cache

A nyelvenkénti katalógus egy Symfony cache pool-ban van (`hgabka_translator.cache.pool`), a Symfony saját lefordított katalógusfájljai mellett. Mentés, import vagy törlés után (bárhonnan, nem csak az adminból) mindkettő automatikusan törlődik. Kézzel:

```bash
bin/console hgabka:translator:cache:clear
```

vagy az admin lista „Cache ürítése” gombjával.

**Átállás Redisre kódmódosítás nélkül**: csak egy pool-t kell definiálni és megadni:

```yaml
framework:
    cache:
        pools:
            cache.hgabka_translator:
                adapter: cache.adapter.redis
                provider: '%env(REDIS_DSN)%'

hgabka_translator:
    cache:
        pool: cache.hgabka_translator
```

Több szerveren a pool közös (Redis), a Symfony saját `catalogue.*` fájljait pedig minden szerver a saját cache mappájában tartja; ezeket a `hgabka:translator:cache:clear` törli, telepítéskor érdemes lefuttatni.

## Jogosultságok

A Sonata szerepkör handler szerepköreit használja, az admin service id-ja `hg_translator.admin.translation`:

`ROLE_HG_TRANSLATOR_ADMIN_TRANSLATION_{LIST,CREATE,EDIT,DELETE,EXPORT,ALL}`

Az import `create` és `edit`, az export `export`, a cache ürítés `edit` jogot kér. Pl.:

```yaml
security:
    role_hierarchy:
        ROLE_TRANSLATOR_ADMIN: [ROLE_HG_TRANSLATOR_ADMIN_TRANSLATION_ALL]
```

> **Biztonság:** a fordítást szerkesztő felhasználó HTML-t is beírhat, ami ott, ahol egy sablon `|raw`-val írja ki a fordítást, lefut. Ezt a szerepkört csak megbízható felhasználó kapja.

## Import / export

- Fájlokból: admin „Import fájlokból” vagy `bin/console hgabka:translator:import [--force] [--bundle=NévBundle]`. Alapból csak a hiányzó szövegeket adja hozzá, `--force`-szal felülír.
- CSV oszlopok: `Domain, Key, Description, <nyelvek>`. A nyelvoszlopok fejléce a nyelv angol neve (`Hungarian`, `English`); importkor a nyelvkód (`hu`, `en`) is jó, a fejlécekben a kis- és nagybetű nem számít. A `description` a fordítónak szóló megjegyzés a kulcshoz (nem fordítható, az oldalon nem jelenik meg); importkor az oszlop elhagyható, meglévő leírást csak `force` ír felül. Az import az üres cellákat kihagyja, törölni nem töröl. A `= + - @` kezdetű cellák exportkor védő aposztrófot kapnak (táblázatkezelő formulák ellen), importkor ez lekerül.

### XLSX

Az admin „Export” gombja egy oldalt nyit, ahol XLSX vagy CSV választható (az oszlopok azonosak), az „Import” oldal mindkét formátumot fogadja (XLSX-nél az első munkalapot olvassa). Az XLSX celláit szövegként írja, ezért ott nincs szükség a védő aposztrófra.

### Parancssorból

```bash
bin/console hgabka:translator:export var/export                          # YAML: domain.locale.yaml fájlok a mappába
bin/console hgabka:translator:export var/t.xlsx --format=xlsx            # vagy csv
bin/console hgabka:translator:export var/export --locale=en --domain=messages
bin/console hgabka:translator:import-file var/t.xlsx [--force]           # csv, xlsx vagy domain.locale.yaml
```

A YAML-ban a leírásnak nincs helye, az csak a CSV-ben és az XLSX-ben utazik.

## Headless JSON API

Opt-in: az útvonalakat a kívánt prefixszel kell importálni.

```yaml
hgabka_translator_api:
    resource: '@HgabkaTranslatorBundle/config/routing_api.yaml'
    prefix: /api/v1
```

| Végpont | Válasz |
| --- | --- |
| `GET /translations/{locale}/{domain}` | `{locale, domain, messages}`: a fájlok és az adatbázis együtt, a hiányzó kulcsok a tartalék nyelvből |

```yaml
hgabka_translator:
    api:
        domains: ['frontend']   # alapból üres: az admin és az e-mailek szövegei ne kerüljenek ki
```

Ha a node-bundle (8.24) is telepítve van, a végpontok bekerülnek a `GET /openapi.json` leírásba, a hibák JSON-ok és a válaszok sütimentesek.

## Tesztek

```bash
php vendor/bin/phpunit
```

## Változások

### 8.10.0

- Első kiadás: adatbázisban tárolt fordítások Sonata adminnal (inline szerkesztés, a2lix nyelvi tabok, konfigurálható domainek, nyelvoszlop-választó), konfigurálható cache pool (Redis is), CSV export/import, import fájlokból, cache parancsok és toolbar panel.

### 8.10.1

- A domain címkéje (`domains`) fordítási kulcs, a lista domain oszlopa is a lefordított címkét mutatja (a nyers domain a `title`-ben); az alapértelmezett címke a bundle `hg_translator.domain.messages` kulcsa.

### 8.10.2

- Javítás: a lista oldalcíme (`title` és `navbar_title`) a lista saját sablonjában is meg van adva, így az olyan projektekben is megjelenik, ahol a lista sablon a breadcrumbból építi a címet.

### 8.11.0

- Új `description` mező a kulcsokhoz (űrlap, lista, CSV export/import). **Migráció kell** (`hg_translator_translation.description`).
- A `createdAt` / `updatedAt` a `TimestampableEntity` traitet használja: `getCreatedAt()` / `getUpdatedAt()` a publikus property-k helyett.

### 8.11.1

- Javítás: a kulcs `updatedAt` mezője akkor is frissül, ha csak egy szövege változik (felvétel, módosítás, törlés).

### 8.11.2

- `ide-twig.json`: a PhpStorm is megtalálja a `@HgabkaTranslator` sablonokat.

### 8.12.0

- XLSX export és import az adminban, közös „Export” és „Import” oldal a CSV-vel. A route-ok `table_export` és `table_import` lettek.
- Új parancsok: `hgabka:translator:export` (YAML, CSV, XLSX) és `hgabka:translator:import-file`.
- Új függőség: `phpoffice/phpspreadsheet`, `symfony/yaml`.

### 8.12.1

- Javítás: az export és import oldalon nem jelenik meg dupla csillag a kötelező mezőknél.

### 8.12.2

- A CSV és XLSX export fejlécei nagybetűsek, a nyelvoszlopoké a nyelv angol neve (`Hungarian`, `English`). A korábbi fejlécű fájlok is importálhatók.

### 8.13.0

- A `Translation` és a `TranslationValue` típusos (`@implements TranslatableInterface<TranslationValue>`, `TranslationInterface<Translation>`); a `Translation` megkapta az absztrakttá vált `getTranslationEntityClass()` metódust. A Doctrine leképezésből kikerült az `alias` opció (DoctrineBundle 3.4 deprecation, az ORM nem támogat entitás névtér aliast). Követelmény: `hgabka/utils-bundle` ^8.12.0.

### 8.13.1

- A `hgabka_translator.domains` kulcsai (a domain nevek) kötőjellel együtt maradnak meg: a Symfony konfig a tömbkulcsokban a kötőjelet aláhúzásra cserélte, így az `app-admin` domain `app_admin` lett volna, és az import, a szűrő és az adatbázis sor nem találta volna.

### 8.13.4

- A sikertelen mentés hibája a `hgabka/utils-bundle` `myAlert` ablakában jelenik meg.

### 8.13.5

- A táblázat-import fájlválasztó gombja az admin nyelvén jelenik meg.

### 8.14.0

- Headless API: a publikus domainek üzenetei (lásd [Headless JSON API](#headless-json-api)).
