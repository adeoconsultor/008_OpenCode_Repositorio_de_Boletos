#!/bin/bash

# =============================================================
#  deploy.sh — Envia arquivos alterados para o FTP da Molin
#  Uso: bash script_ftp/deploy.sh
# =============================================================

# Cores para o terminal
RED='\033[0;31m'
GREEN='\033[0;32m'
YELLOW='\033[1;33m'
BLUE='\033[0;34m'
CYAN='\033[0;36m'
BOLD='\033[1m'
NC='\033[0m' # sem cor

# Diretório do script e raiz do subprojeto boletos/
SCRIPT_DIR="$(cd "$(dirname "$0")" && pwd)"
PROJECT_ROOT="$(cd "$SCRIPT_DIR/.." && pwd)"

CONFIG_FILE="$SCRIPT_DIR/.ftp-config"

# Verifica se o .ftp-config existe
if [ ! -f "$CONFIG_FILE" ]; then
    echo -e "${RED}Erro: arquivo .ftp-config não encontrado em $CONFIG_FILE${NC}"
    exit 1
fi

# Carrega configurações
source "$CONFIG_FILE"

# Localiza a raiz do repositório git (pode estar acima de boletos/)
GIT_ROOT=$(git -C "$PROJECT_ROOT" rev-parse --show-toplevel 2>/dev/null)
if [ -z "$GIT_ROOT" ]; then
    echo -e "${RED}Erro: não é um repositório Git.${NC}"
    exit 1
fi

# Prefixo relativo de boletos/ dentro do repo (ex: "boletos/")
SUBDIR=$(git -C "$PROJECT_ROOT" rev-parse --show-prefix)
# Remove barra final
SUBDIR="${SUBDIR%/}"

echo -e "${BOLD}${BLUE}"
echo "  ╔══════════════════════════════════════╗"
echo "  ║     Deploy FTP — Boletos Molin       ║"
echo "  ╚══════════════════════════════════════╝"
echo -e "${NC}"
echo -e "${CYAN}  Servidor : ${NC}$FTP_HOST"
echo -e "${CYAN}  Destino  : ${NC}$FTP_REMOTE_PATH"
echo -e "${CYAN}  Projeto  : ${NC}$PROJECT_ROOT"
echo ""

# Coleta arquivos alterados dentro de boletos/ e remove o prefixo do subdiretório
CHANGED_FILES=$(git -C "$GIT_ROOT" status --porcelain \
    | grep -E '^( M|M |MM|A |AM|\?\?)' \
    | sed 's/^...//' \
    | grep "^${SUBDIR}/" \
    | sed "s|^${SUBDIR}/||")

if [ -z "$CHANGED_FILES" ]; then
    echo -e "${YELLOW}  Nenhum arquivo alterado encontrado.${NC}"
    echo ""
    echo -e "  Dica: use ${BOLD}git status${NC} para verificar o estado do repositório."
    exit 0
fi

# Conta e exibe os arquivos
COUNT=$(echo "$CHANGED_FILES" | wc -l)
echo -e "${BOLD}  Arquivos alterados para envio (${COUNT}):${NC}"
echo ""

while IFS= read -r file; do
    echo -e "  ${YELLOW}→${NC} $file"
done <<< "$CHANGED_FILES"

echo ""
echo -e "${BOLD}  Deseja enviar para o FTP? (s/n):${NC} \c"
read -r CONFIRM

if [[ "$CONFIRM" != "s" && "$CONFIRM" != "S" ]]; then
    echo ""
    echo -e "${YELLOW}  Envio cancelado.${NC}"
    exit 0
fi

echo ""
echo -e "${BOLD}  Iniciando envio...${NC}"
echo ""

SUCCESS=0
FAIL=0
ERRORS=()

while IFS= read -r file; do
    LOCAL_FILE="$PROJECT_ROOT/$file"
    REMOTE_FILE="$FTP_REMOTE_PATH/$file"

    # Garante que o diretório remoto existe extraindo o path sem o nome do arquivo
    REMOTE_DIR=$(dirname "$REMOTE_FILE")

    if [ -f "$LOCAL_FILE" ]; then
        # Faz o upload via curl
        RESULT=$(curl --silent \
            --ftp-create-dirs \
            --user "$FTP_USER:$FTP_PASS" \
            --upload-file "$LOCAL_FILE" \
            "ftp://$FTP_HOST:$FTP_PORT$REMOTE_DIR/" \
            2>&1)

        if [ $? -eq 0 ]; then
            echo -e "  ${GREEN}✔${NC} $file"
            SUCCESS=$((SUCCESS + 1))
        else
            echo -e "  ${RED}✘${NC} $file"
            ERRORS+=("$file: $RESULT")
            FAIL=$((FAIL + 1))
        fi
    else
        echo -e "  ${YELLOW}⚠${NC} $file ${YELLOW}(diretório ou arquivo não encontrado — ignorado)${NC}"
    fi
done <<< "$CHANGED_FILES"

echo ""
echo -e "${BOLD}  ══════════════════════════════════════${NC}"
echo -e "  ${GREEN}Enviados com sucesso : $SUCCESS${NC}"
if [ $FAIL -gt 0 ]; then
    echo -e "  ${RED}Falhas               : $FAIL${NC}"
    echo ""
    echo -e "${RED}  Detalhes dos erros:${NC}"
    for err in "${ERRORS[@]}"; do
        echo -e "  ${RED}  • $err${NC}"
    done
fi
echo -e "${BOLD}  ══════════════════════════════════════${NC}"
echo ""
