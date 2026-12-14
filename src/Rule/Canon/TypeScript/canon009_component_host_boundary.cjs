"use strict";
const {ts, parseSources} = require("../../../Parser/JavaScript/parser_source.cjs");
const prefixes = JSON.parse(process.argv[2]);

parseSources(['ts', 'tsx', 'mts', 'cts'], (source, location, hard, semantic) => {
    function check(specifier, node, candidates) {
        if (!specifier || !(ts.isStringLiteral(specifier) || ts.isNoSubstitutionTemplateLiteral(specifier))) return;
        const name = specifier.text;
        if (prefixes.some(prefix => name === prefix || name.startsWith(prefix + "/"))) {
            candidates.push(location(node) + " references private Host module " + name + ".");
        }
    }
    function visit(node) {
        if (ts.isImportDeclaration(node) || ts.isExportDeclaration(node)) {
            check(node.moduleSpecifier, node, hard);
        } else if (ts.isImportEqualsDeclaration(node) && ts.isExternalModuleReference(node.moduleReference)) {
            check(node.moduleReference.expression, node, hard);
        } else if (ts.isImportTypeNode(node) && ts.isLiteralTypeNode(node.argument)) {
            check(node.argument.literal, node, hard);
        } else if (ts.isCallExpression(node) && node.arguments.length) {
            if (node.expression.kind === ts.SyntaxKind.ImportKeyword) {
                check(node.arguments[0], node, hard);
            } else if (ts.isIdentifier(node.expression) && node.expression.text === "require") {
                check(node.arguments[0], node, semantic);
            }
        }
        ts.forEachChild(node, visit);
    }
    visit(source);
});
