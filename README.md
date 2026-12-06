# Fusio CLI

[Fusio](https://www.fusio-project.org/) is an open source API management platform which helps to create innovative API
solutions. This package (`fusio/cli`) contains the command line client for Fusio. It talks to the backend API of a
Fusio instance and allows you to manage and version your whole configuration from the terminal or from a CI/CD
pipeline.

It provides the following features:

* **Authentication**: log in to a Fusio instance and store the access token
* **Deploy**: describe a Fusio instance in YAML files and apply them to an instance
* **Snapshot**: download the configuration of an existing instance and write it back to deployable files
* **Export / Import**: move the complete configuration between instances as one JSON document
* **Entity management**: list, show, create, update and delete single entities

## Commands

Every command can be listed with `list` and described with `<command> --help`.

### Authentication

| Command       | Description                                   |
|---------------|-----------------------------------------------|
| `login`       | Login at the Fusio instance                   |
| `logout`      | Logout from the instance                      |
| `whoami`      | Shows the currently logged in user            |

### Deploy

| Command                   | Description                                                                          |
|---------------------------|--------------------------------------------------------------------------------------|
| `deploy [file]`           | Deploys a Fusio YAML definition, defaults to `.fusio.yml` in the base directory      |
| `snapshot <base_path>`    | Writes the configuration of the instance to files below the directory                |
| `export [file]`           | Exports the complete configuration as JSON to a file or stdout                       |
| `import <file>`           | Imports a JSON file created by `export`                                              |

`deploy` and `import` are idempotent: an entity is looked up by its name and updated if it exists, otherwise it is
created.

### Entity management

For most entities there is a set of CRUD commands in the form `<type>:<action>`, i.e. `action:list`,
`operation:detail`, `schema:create`, `scope:update` or `connection:delete`.

Available types: `action`, `agent`, `app`, `category`, `connection`, `cronjob`, `event`, `operation`, `plan`, `rate`,
`role`, `schema`, `scope`, `user`. Additionally there is a read-only `log:list` command.

## Deploy

The deploy command reads a `.fusio.yml` file which describes the desired state of an instance. Each top level key is an
entity type, the value is either an inline map (name as key) or an `!include` of another YAML, JSON or PHP file:

```yaml
action: !include resources/action.yaml
config: !include resources/config.yaml
connection: !include resources/connection.yaml
operation: !include resources/operation.yaml
schema: !include resources/schema.yaml
scope:
  Scope-A:
    description: "foo"
```

An operation could look like this:

```yaml
bar:
  description: Example bar GET method
  httpMethod: GET
  httpPath: /bar
  httpCode: 200
  incoming: Request-Schema
  outgoing: Response-Schema
  throws:
    500: Error-Schema
  action: Test-Action
  scopes:
    - foo
```

Supported types are `action`, `agent`, `config`, `connection`, `cronjob`, `event`, `operation`, `plan`, `rate`, `role`,
`schema` and `scope`. Entities are deployed type by type (actions first, operations and agents last), so references
like an operation which uses an action can be resolved. Environment variables can be used inside the YAML files and are replaced before the
file is parsed. Operations can also be generated from a PHP file which returns a closure and uses the
`Fusio\Cli\Builder\Operation` builder.

## Snapshot

The snapshot command is the reverse of the deploy command. It reads all entities from the instance you are logged in to
and writes them as files, which can then be committed to a repository and deployed to another (or a fresh) instance:

```
snapshot ./out
deploy ./out/.fusio.yml
```

The following structure is written:

```
out/
├── .fusio.yml                  Entry file which includes the index files, used by deploy
└── resources/
    ├── action.yaml             Index of all actions
    ├── actions/My-Action.yaml  One file per action
    ├── config.yaml             Simple name / value map
    ├── schema.yaml
    ├── schemas/My-Schema.json  Schemas are written as JSON
    └── ...
```

The target directory must exist, relative paths are resolved against the current working directory. Existing files are
overwritten, files of entities which were deleted on the instance are not removed.

## Export and import

`export` writes the complete configuration as one JSON document, `import` reads such a document and applies it to an
instance. This is useful for copying a configuration between instances without having to maintain files.

```
export backup.json
import backup.json
```

## Development

```
composer install
composer tests
vendor/bin/phpstan analyse
```
