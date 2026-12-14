"use strict";
const {ts, parseSources} = require("../../../Parser/JavaScript/parser_source.cjs");

const ROLES = new Set(['builder', 'responder', 'policy', 'repository', 'service', 'controller', 'provider', 'factory', 'recorder', 'verifier', 'authenticator', 'codec', 'resolver', 'command', 'handler', 'validator', 'parser', 'renderer', 'reader', 'writer', 'serializer', 'client', 'server', 'facade', 'router', 'middleware', 'schema', 'entity', 'dto']);

function tokens(name) {
    return name.replace(/([A-Z]+)([A-Z][a-z])/g, "$1_$2")
        .replace(/([a-z0-9])([A-Z])/g, "$1_$2")
        .toLowerCase().split(/[_.-]+/).filter(Boolean);
}

function leadingRoles(parts) {
    const roles = [];
    for (const token of parts) {
        if (!ROLES.has(token)) break;
        roles.push(token);
    }
    return roles;
}

function compare(roles, root, location, hard, semantic) {
    const distinct = [...new Set(roles)];
    if (distinct.length > 1) {
        semantic.push(location + " declares compound role tokens; review dominant responsibility.");
    } else if (distinct.length === 1 && root !== null && root !== distinct[0]) {
        if (ROLES.has(root)) {
            hard.push(location + " declares role " + distinct[0] + " under " + root + "/.");
        } else {
            semantic.push(location + " declares role " + distinct[0] + " under unrecognized role root " + root + "/.");
        }
    }
}

parseSources(['ts', 'tsx', 'mts', 'cts'], (source, location, hard, semantic, file) => {
    const root = file.firstDirectory === null ? null : file.firstDirectory.toLowerCase();
    let name = file.path.split("/").pop().replace(/\.[^.]+$/, "");
    if (name.endsWith(".d")) name = name.slice(0, -2);
    const parts = tokens(name);
    if (parts.length && ROLES.has(parts[parts.length - 1]) && parts.slice(0, -1).some(token => !ROLES.has(token))) {
        hard.push(file.path + " places role after context in module name; role must come first.");
    } else {
        compare(leadingRoles(parts), root, file.path, hard, semantic);
    }

    // Only named top-level class declarations and direct variable-bound
    // class expressions; no inference from function names or nested types.
    function className(identifier) {
        if (!identifier || !ts.isIdentifier(identifier)) return;
        const parts = tokens(identifier.text);
        const roles = [...leadingRoles(parts), ...leadingRoles([...parts].reverse())];
        compare(roles, root, location(identifier) + " class " + identifier.text, hard, semantic);
    }

    for (const statement of source.statements) {
        if (ts.isClassDeclaration(statement)) {
            className(statement.name);
        } else if (ts.isVariableStatement(statement)) {
            for (const decl of statement.declarationList.declarations) {
                if (decl.initializer && ts.isClassExpression(decl.initializer)) {
                    className(decl.name);
                    if (!ts.isIdentifier(decl.name) || decl.name.text !== decl.initializer.name?.text) {
                        className(decl.initializer.name);
                    }
                }
            }
        }
    }
});
