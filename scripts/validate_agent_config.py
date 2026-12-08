from pathlib import Path
import re
import tomllib

ROOT = Path(__file__).resolve().parents[1]


def frontmatter(path):
    content = path.read_text(encoding="utf-8")
    fields = content.split("---", 2)
    if len(fields) != 3 or fields[0] or not fields[2].strip():
        raise ValueError(f"{path}: expected frontmatter and instructions")
    values = dict(re.findall(r"^([a-z]+): ([^\r\n]+)$", fields[1], re.MULTILINE))
    return values, fields[2]


def main():
    if (ROOT / "CLAUDE.md").read_text(encoding="utf-8").strip() != "@AGENTS.md":
        raise ValueError("CLAUDE.md must import the shared instructions")

    skills = ROOT / ".agents/skills"
    adapters = ROOT / ".claude/skills"
    canonical = {path.parent.name: path for path in skills.glob("*/SKILL.md")}
    wrappers = {path.parent.name: path for path in adapters.glob("*/SKILL.md")}
    if not canonical or canonical.keys() != wrappers.keys():
        raise ValueError("Both clients must expose the same skills")

    for name, path in canonical.items():
        fields, _ = frontmatter(path)
        if (fields.get("name") != name or not re.fullmatch(r"[a-z0-9]+(?:-[a-z0-9]+)*", name)
                or len(name) > 64 or not 1 <= len(fields.get("description", "").strip()) <= 1024):
            raise ValueError(f"{path}: invalid skill name or description")
        adapted, text = frontmatter(wrappers[name])
        target = f"../../../.agents/skills/{name}/SKILL.md"
        if fields != adapted or f"]({target})" not in text or (wrappers[name].parent / target).resolve() != path:
            raise ValueError(f"{wrappers[name]}: skill adapter is out of sync")

    codex = {path.stem: path for path in (ROOT / ".codex/agents").glob("*.toml")}
    claude = {path.stem: path for path in (ROOT / ".claude/agents").glob("*.md")}
    roles = {path.stem: path for path in (ROOT / ".agents/roles").glob("*.md")}
    if not codex or codex.keys() != claude.keys() or codex.keys() != roles.keys():
        raise ValueError("Both clients must expose the same canonical roles")

    for name, path in codex.items():
        profile = tomllib.loads(path.read_text(encoding="utf-8"))
        fields, instructions = frontmatter(claude[name])
        role, role_instructions = frontmatter(roles[name])
        if profile.get("name") != name or fields.get("name") != name:
            raise ValueError(f"{name}: mismatched profile names")
        if (profile.get("description") != fields.get("description")
                or role.get("description") != fields.get("description") or role.get("name") != name
                or not fields.get("description")):
            raise ValueError(f"{name}: mismatched descriptions")
        allowed = "Read, Grep, Glob, Edit, Write" if name == "laracloak-documentation-maintainer" else "Read, Grep, Glob"
        if (fields.get("tools") != allowed or role.get("tools") != allowed or fields.get("model") != "inherit"
                or set(profile) != {"name", "description", "developer_instructions"}
                or profile.get("developer_instructions", "").strip() != instructions.strip()):
            raise ValueError(f"{name}: tools, inheritance or instructions are out of sync")
        if f".agents/roles/{name}.md" not in instructions:
            raise ValueError(f"{name}: missing canonical role")
        if not any(f".agents/skills/{skill}/SKILL.md" in role_instructions for skill in canonical):
            raise ValueError(f"{name}: missing canonical skill")

    print(f"Validated {len(canonical)} skills and {len(codex)} agent profiles.")


if __name__ == "__main__":
    main()
