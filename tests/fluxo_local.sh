#!/usr/bin/env bash
# Teste automatico do fluxo do bingo no ambiente LOCAL (http://localhost/bingo + banco bingo_dev).
# Usa os endpoints de verdade com a sala ZT01 e apaga tudo no fim. Uso: bash tests/fluxo_local.sh

q() { MYSQL_PWD="$(cat ~/.bingo_dev_pass)" mariadb --skip-ssl -N -u bingo_dev bingo_dev -e "$1"; }
URL=http://localhost/bingo
HJ=/tmp/jar_host.txt; PJ=/tmp/jar_jog.txt
C1='{"B":[1,2,3,4,5],"I":[16,17,18,19,20],"N":[31,32,33,34],"G":[46,47,48,49,50],"O":[61,62,63,64,65]}'
FALHAS=0; TOTAL=0

checa()      { TOTAL=$((TOTAL+1)); if [ "$2" = "$3" ]; then printf "PASSOU  %s -> '%s'\n" "$1" "$3"; else printf "FALHOU  %s -> esperado '%s', obtido '%s'\n" "$1" "$2" "$3"; FALHAS=$((FALHAS+1)); fi; }
bingo_de()   { echo "$1" | grep -o '"bingo":[a-z]*' | cut -d: -f2; }
numero_de()  { echo "$1" | grep -o '"numero":[0-9]*' | cut -d: -f2; }
tem()        { echo "$1" | grep -c "$2"; }
sortear()    { curl -s -b "$HJ" -c "$HJ" $URL/ajax_sortear.php; }
host_txt()   { curl -s -b "$HJ" -c "$HJ" "$URL/$1"; }
host_get()   { curl -s -o /dev/null -w "%{http_code}" -b "$HJ" -c "$HJ" "$URL/$1"; }
modos()      { q "SELECT modos_ganhos FROM cartelas WHERE partida_id=$PID"; }
status_p()   { q "SELECT status FROM partidas WHERE id=$PID"; }
status_pr()  { q "SELECT status FROM premios WHERE id=$1"; }
modo_atual() { q "SELECT modo_vitoria FROM partidas WHERE id=$PID"; }
limpar() {
  local P T
  for P in $(q "SELECT id FROM partidas WHERE codigo_sala='ZT01'"); do
    for T in premios desempate votos numeros_sorteados cartelas jogadores; do q "DELETE FROM $T WHERE partida_id=$P"; done
    q "DELETE FROM partidas WHERE id=$P"
  done
}
trap 'limpar; rm -f "$HJ" "$PJ"' EXIT

# Cria a sala ZT01, 1 jogador com cartela completa e deixa so as bolas 69-72 por sortear.
preparar_sala() {
  limpar; rm -f "$HJ" "$PJ"
  checa "host cria a sala ZT01" 302 "$(curl -s -o /dev/null -w "%{http_code}" -c "$HJ" -X POST --data-urlencode "nome=TESTEHOST" -d "codigo_manual=ZT01" $URL/criar_sala.php)"
  PID=$(q "SELECT id FROM partidas WHERE codigo_sala='ZT01'")
  checa "jogador entra com PIN e cartela" 302 "$(curl -s -o /dev/null -w "%{http_code}" -c "$PJ" -X POST --data-urlencode "nick=JOGADOR1" -d "codigo_sala=ZT01" --data-urlencode "pin=1234" --data-urlencode "numeros_final=$C1" $URL/entrar_sala.php)"
  local VALORES="" ORD=0 n
  for n in $(seq 1 75); do case $n in 69|70|71|72) continue;; esac; ORD=$((ORD+1)); VALORES="$VALORES${VALORES:+,}($PID,$n,$ORD)"; done
  q "INSERT INTO numeros_sorteados (partida_id, numero, ordem) VALUES $VALORES"
}

cenario_trava() {
  echo; echo "##### TRAVA DE PREMIO #####"
  preparar_sala
  local BOLAS0 R P1 P2
  BOLAS0=$(q "SELECT COUNT(*) FROM numeros_sorteados WHERE partida_id=$PID")
  R=$(sortear)
  checa "sem nenhum premio: sorteio recusado ('Cadastre e ative')" 1 "$(tem "$R" 'Cadastre e ative')"
  checa "sem nenhum premio: nenhuma bola foi sorteada" "$BOLAS0" "$(q "SELECT COUNT(*) FROM numeros_sorteados WHERE partida_id=$PID")"
  host_get "ajax_adicionar_premio.php?nome=P1" >/dev/null
  P1=$(q "SELECT id FROM premios WHERE partida_id=$PID AND nome_premio='P1'")
  checa "1o premio cadastrado ja nasce ativo" em_jogo "$(status_pr "$P1")"
  host_get "ajax_adicionar_premio.php?nome=P2" >/dev/null
  P2=$(q "SELECT id FROM premios WHERE partida_id=$PID AND nome_premio='P2'")
  checa "2o premio cadastrado nasce pendente (ja ha um ativo)" pendente "$(status_pr "$P2")"
  q "UPDATE premios SET status='pendente' WHERE id=$P1"
  R=$(sortear)
  checa "so com premio pendente: sorteio recusado ('Ative um')" 1 "$(tem "$R" 'Ative um pr')"
  host_get "ajax_ativar_premio.php?id=$P1" >/dev/null
  checa "P1 ativado" em_jogo "$(status_pr "$P1")"
  R=$(sortear)
  checa "com premio ativo: sorteio funciona (cartela cheia ganha)" true "$(bingo_de "$R")"
  host_get "ajax_adicionar_premio.php?nome=Honra%20ao%20M%C3%A9rito" >/dev/null
  checa "durante o bingo pendente: novo premio (Honra ao Merito) fica pendente" pendente "$(q "SELECT status FROM premios WHERE partida_id=$PID AND nome_premio='Honra ao Mérito'")"
  R=$(host_txt "ajax_ativar_premio.php?id=$P2")
  checa "bingo pendente: trocar o premio e recusado ('Resolva o bingo')" 1 "$(tem "$R" 'Resolva o bingo')"
  checa "P1 continua ativo" em_jogo "$(status_pr "$P1")"
  checa "P2 continua pendente" pendente "$(status_pr "$P2")"
  R=$(host_txt "ajax_mudar_modo.php?modo=linha")
  checa "bingo pendente: trocar o modo e recusado ('Resolva o bingo')" 1 "$(tem "$R" 'Resolva o bingo')"
  checa "modo continua cheia" cheia "$(modo_atual)"
  checa "host resolve a premiacao (dividir)" 302 "$(host_get "resolver_vitoria.php?acao=dividir")"
  checa "P1 entregue" entregue "$(status_pr "$P1")"
  q "UPDATE premios SET status='entregue' WHERE partida_id=$PID"
  R=$(sortear)
  checa "todos os premios entregues: sorteio recusado ('Todos os')" 1 "$(tem "$R" 'Todos os pr')"
  R=$(host_txt "ajax_mudar_modo.php?modo=xyz")
  checa "modo invalido e recusado ('Modo de vit')" 1 "$(tem "$R" 'Modo de vit')"
  checa "modo continua cheia" cheia "$(modo_atual)"
  host_get "ajax_mudar_modo.php?modo=coluna" >/dev/null
  checa "modo valido (coluna) e aceito" coluna "$(modo_atual)"
}

cenario_regra2() {
  echo; echo "##### REGRA 2: GANHADOR REPETIDO #####"
  preparar_sala
  local R N P1 P2 P3
  q "INSERT INTO premios (partida_id, nome_premio, status) VALUES ($PID,'P1','em_jogo'),($PID,'P2','pendente'),($PID,'P3','pendente')"
  P1=$(q "SELECT id FROM premios WHERE partida_id=$PID AND nome_premio='P1'")
  P2=$(q "SELECT id FROM premios WHERE partida_id=$PID AND nome_premio='P2'")
  P3=$(q "SELECT id FROM premios WHERE partida_id=$PID AND nome_premio='P3'")

  R=$(sortear); N=$(numero_de "$R")
  checa "1o premio, modo cheia: a cartela cheia ganha" true "$(bingo_de "$R")"
  checa "bola sorteada e uma das que faltavam (69-72)" sim "$([ "${N:-0}" -ge 69 ] && [ "${N:-0}" -le 72 ] && echo sim || echo nao)"
  checa "status da partida apos o bingo" bingo "$(status_p)"
  checa "host resolve a premiacao (dividir)" 302 "$(host_get "resolver_vitoria.php?acao=dividir")"
  checa "premio 1 entregue" entregue "$(status_pr "$P1")"
  checa "partida volta a aberta" aberta "$(status_p)"
  checa "cartela lembra que ganhou 'cheia'" cheia "$(modos)"

  host_get "ajax_ativar_premio.php?id=$P2" >/dev/null
  checa "premio 2 ativo" em_jogo "$(status_pr "$P2")"
  R=$(sortear)
  checa "2o premio, MESMO modo: o mesmo jogador NAO ganha de novo" false "$(bingo_de "$R")"

  host_get "ajax_mudar_modo.php?modo=linha" >/dev/null
  checa "modo trocado para linha" linha "$(modo_atual)"
  R=$(sortear)
  checa "outro modo: pode ganhar em 'linha'" true "$(bingo_de "$R")"
  checa "host resolve a premiacao (dividir)" 302 "$(host_get "resolver_vitoria.php?acao=dividir")"
  checa "premio 2 entregue" entregue "$(status_pr "$P2")"
  checa "cartela lembra 'cheia,linha'" "cheia,linha" "$(modos)"

  host_get "ajax_ativar_premio.php?id=$P3" >/dev/null
  checa "premio 3 ativo" em_jogo "$(status_pr "$P3")"
  R=$(sortear)
  checa "3o premio, ainda em 'linha': NAO ganha linha de novo" false "$(bingo_de "$R")"
  checa "essa rodada sorteou uma bola de fato" sim "$([ -n "$(numero_de "$R")" ] && echo sim || echo nao)"

  checa "host recomeca a partida" 302 "$(host_get "reset_partida.php")"
  checa "RECOMECAR limpa a memoria de vitorias" "" "$(modos)"
  checa "RECOMECAR zera as bolas" 0 "$(q "SELECT COUNT(*) FROM numeros_sorteados WHERE partida_id=$PID")"
}

cenario_honra() {
  echo; echo "##### MODO HONRA AO MERITO #####"
  preparar_sala
  local R
  R=$(sortear)
  checa "Honra desmarcada e sem premio: recusa e avisa que pode marcar a Honra" 1 "$(tem "$R" 'marque Honra')"
  host_get "ajax_honra_merito.php?ligado=1" >/dev/null
  checa "Honra ao Merito ligada" 1 "$(q "SELECT honra_merito FROM partidas WHERE id=$PID")"
  R=$(sortear)
  checa "Honra ligada, sem premio ativo: o sorteio roda e a cartela cheia ganha" true "$(bingo_de "$R")"
  checa "host resolve a premiacao (dividir)" 302 "$(host_get "resolver_vitoria.php?acao=dividir")"
  checa "foi criado e entregue o premio 'Honra ao Merito'" 1 "$(q "SELECT COUNT(*) FROM premios WHERE partida_id=$PID AND nome_premio='Honra ao Mérito' AND status='entregue'")"
  checa "partida volta a aberta" aberta "$(status_p)"
  R=$(sortear)
  checa "proxima bola sorteia normalmente (sem trava)" sim "$([ -n "$(numero_de "$R")" ] && echo sim || echo nao)"
  checa "regra 2 continua valendo: o mesmo jogador nao ganha 'cheia' de novo" false "$(bingo_de "$R")"
  host_get "ajax_adicionar_premio.php?nome=Camiseta" >/dev/null
  checa "premio real cadastrado nasce ativo" em_jogo "$(q "SELECT status FROM premios WHERE partida_id=$PID AND nome_premio='Camiseta'")"
  checa "premio ativo cadastrado desmarca a Honra" 0 "$(q "SELECT honra_merito FROM partidas WHERE id=$PID")"
  host_get "ajax_mudar_modo.php?modo=linha" >/dev/null
  R=$(sortear)
  checa "outro modo: ganha, e o premio real tem prioridade sobre a Honra" true "$(bingo_de "$R")"
  checa "host resolve a premiacao (dividir)" 302 "$(host_get "resolver_vitoria.php?acao=dividir")"
  checa "Camiseta entregue" entregue "$(q "SELECT status FROM premios WHERE partida_id=$PID AND nome_premio='Camiseta'")"
  checa "nenhuma segunda Honra foi criada" 1 "$(q "SELECT COUNT(*) FROM premios WHERE partida_id=$PID AND nome_premio='Honra ao Mérito'")"
  checa "a Honra NAO volta sozinha depois da entrega do premio" 0 "$(q "SELECT honra_merito FROM partidas WHERE id=$PID")"
  host_get "ajax_honra_merito.php?ligado=0" >/dev/null
  checa "Honra desmarcada (nao ha bingo pendente)" 0 "$(q "SELECT honra_merito FROM partidas WHERE id=$PID")"
  R=$(sortear)
  checa "desmarcada e todos os premios entregues: recusa ('Todos os')" 1 "$(tem "$R" 'Todos os pr')"
  host_get "ajax_honra_merito.php?ligado=1" >/dev/null
  host_get "ajax_mudar_modo.php?modo=coluna" >/dev/null
  R=$(sortear)
  checa "Honra ligada de novo: ganha em 'coluna'" true "$(bingo_de "$R")"
  R=$(host_txt "ajax_honra_merito.php?ligado=0")
  checa "bingo pendente: desmarcar a Honra e recusado ('Resolva o bingo')" 1 "$(tem "$R" 'Resolva o bingo')"
  checa "a Honra continua marcada" 1 "$(q "SELECT honra_merito FROM partidas WHERE id=$PID")"
}

cenario_trava
cenario_regra2
cenario_xss() {
  echo; echo "##### XSS E VALIDACAO DE APELIDO #####"
  preparar_sala
  q "DELETE FROM numeros_sorteados WHERE partida_id=$PID"   # reabre a entrada de jogadores
  local R N0 PAG
  curl -s -o /tmp/resp_xss.html -X POST --data-urlencode "nick=<img src=x onerror=1>" -d "codigo_sala=ZT01" --data-urlencode "pin=1234" --data-urlencode "numeros_final=$C1" $URL/entrar_sala.php
  checa "apelido com HTML e recusado (aviso na tela)" 1 "$(tem "$(cat /tmp/resp_xss.html)" 'Apelido inv')"
  checa "nenhum jogador criado com o apelido de HTML" 0 "$(q "SELECT COUNT(*) FROM jogadores WHERE partida_id=$PID AND nome LIKE '<img%'")"
  checa "apelido com acentos e aceito" 302 "$(curl -s -o /dev/null -w "%{http_code}" -X POST --data-urlencode "nick=João Pé" -d "codigo_sala=ZT01" --data-urlencode "pin=1234" --data-urlencode "numeros_final=$C1" $URL/entrar_sala.php)"
  checa "apelido gravado em maiusculas, com acentos" "JOÃO PÉ" "$(q "SELECT nome FROM jogadores WHERE partida_id=$PID AND nome='JOÃO PÉ'")"
  curl -s -o /dev/null -X POST --data-urlencode "nick=ÁÁÁÁÁÁÁÁÁÁÁÁÁÁÁÁÁÁ" -d "codigo_sala=ZT01" --data-urlencode "pin=1234" --data-urlencode "numeros_final=$C1" $URL/entrar_sala.php
  checa "apelido longo cortado em 15 caracteres (nao em bytes)" 15 "$(q "SELECT CHAR_LENGTH(nome) FROM jogadores WHERE partida_id=$PID AND nome LIKE 'ÁÁÁÁ%'")"
  R=$(host_txt "ajax_lista_jogadores.php")
  checa "lista de jogadores online continua sendo JSON valido" ok "$(echo "$R" | python3 -c 'import sys,json; json.load(sys.stdin)' >/dev/null 2>&1 && echo ok || echo erro)"

  N0=$(q "SELECT COUNT(*) FROM partidas")
  curl -s -o /dev/null -X POST --data-urlencode "nome=OUTRO" -d "codigo_manual=AB<>" $URL/criar_sala.php
  checa "criar sala com codigo invalido (AB<>) nao cria a sala" "$N0" "$(q "SELECT COUNT(*) FROM partidas")"
  curl -s -o /dev/null -X POST --data-urlencode "nome=<b>" -d "codigo_manual=ZT02" $URL/criar_sala.php
  checa "criar sala com apelido de HTML nao cria a sala" "$N0" "$(q "SELECT COUNT(*) FROM partidas")"

  q "INSERT INTO partidas (codigo_sala, host_id, status) VALUES (0x5A3C2722, 0, 'aberta')"   # codigo Z<'"
  PAG=$(curl -s $URL/entrar_sala.php)
  checa "codigo de sala com HTML nao aparece cru na pagina" 0 "$(echo "$PAG" | grep -c 'Z<')"
  checa "codigo de sala aparece escapado (Z&lt;)" sim "$([ "$(echo "$PAG" | grep -c 'Z&lt;')" -ge 1 ] && echo sim || echo nao)"
  q "DELETE FROM partidas WHERE codigo_sala=0x5A3C2722"
  rm -f /tmp/resp_xss.html
}

cenario_exclusao() {
  echo; echo "##### HONRA E PREMIO ATIVO: UM DE CADA VEZ #####"
  preparar_sala
  local R P1 P2
  host_get "ajax_honra_merito.php?ligado=1" >/dev/null
  checa "Honra marcada (sem premios)" 1 "$(q "SELECT honra_merito FROM partidas WHERE id=$PID")"
  host_get "ajax_adicionar_premio.php?nome=P1" >/dev/null
  P1=$(q "SELECT id FROM premios WHERE partida_id=$PID AND nome_premio='P1'")
  checa "premio cadastrado ja nasce ativo" em_jogo "$(status_pr "$P1")"
  checa "premio que nasce ativo desmarca a Honra" 0 "$(q "SELECT honra_merito FROM partidas WHERE id=$PID")"
  host_get "ajax_honra_merito.php?ligado=1" >/dev/null
  checa "marcar a Honra" 1 "$(q "SELECT honra_merito FROM partidas WHERE id=$PID")"
  checa "marcar a Honra desativa o premio ativo (volta a pendente)" pendente "$(status_pr "$P1")"
  host_get "ajax_ativar_premio.php?id=$P1" >/dev/null
  checa "ativar o premio" em_jogo "$(status_pr "$P1")"
  checa "ativar o premio desmarca a Honra" 0 "$(q "SELECT honra_merito FROM partidas WHERE id=$PID")"
  host_get "ajax_honra_merito.php?ligado=1" >/dev/null
  host_get "ajax_adicionar_premio.php?nome=P2" >/dev/null
  P2=$(q "SELECT id FROM premios WHERE partida_id=$PID AND nome_premio='P2'")
  checa "com a Honra marcada, o premio novo nasce ativo" em_jogo "$(status_pr "$P2")"
  checa "e desmarca a Honra" 0 "$(q "SELECT honra_merito FROM partidas WHERE id=$PID")"
  R=$(sortear)
  checa "sorteio com o premio ativo: a cartela cheia ganha" true "$(bingo_de "$R")"
  R=$(host_txt "ajax_honra_merito.php?ligado=1")
  checa "bingo pendente: marcar a Honra e recusado ('Resolva o bingo')" 1 "$(tem "$R" 'Resolva o bingo')"
  checa "o premio ativo continua ativo" em_jogo "$(status_pr "$P2")"
  checa "a Honra continua desmarcada" 0 "$(q "SELECT honra_merito FROM partidas WHERE id=$PID")"
}

# Cria uma sala de teste: codigo, status, idade em horas e minutos desde o sinal de vida de um jogador ('-' = sem jogador).
mkroom() {
  q "INSERT INTO partidas (codigo_sala, host_id, status, criado_em) VALUES ('$1', 0, '$2', NOW() - INTERVAL $3 HOUR)"
  local pid
  pid=$(q "SELECT id FROM partidas WHERE codigo_sala='$1'")
  q "INSERT INTO jogadores (partida_id, nome, is_host, ultimo_clique) VALUES ($pid, 'HOST$1', 1, NOW() - INTERVAL $3 HOUR)"
  if [ "$4" != "-" ]; then
    q "INSERT INTO jogadores (partida_id, nome, is_host, ultimo_clique) VALUES ($pid, 'JOG$1', 0, NOW() - INTERVAL $4 MINUTE)"
  fi
}
rmroom() { q "DELETE FROM jogadores WHERE partida_id IN (SELECT id FROM partidas WHERE codigo_sala='$1')"; q "DELETE FROM partidas WHERE codigo_sala='$1'"; }
st_sala() { q "SELECT status FROM partidas WHERE codigo_sala='$1'"; }

cenario_inatividade() {
  echo; echo "##### FECHAMENTO AUTOMATICO DE SALAS INATIVAS #####"
  local cod
  for cod in ZA01 ZB01 ZC01 ZD01 ZE01 ZF01; do rmroom "$cod"; done
  mkroom ZA01 aberta 13 -
  mkroom ZB01 aberta 13 5
  mkroom ZC01 aberta 1 -
  mkroom ZD01 finalizada 13 -
  mkroom ZE01 bingo 13 -
  curl -s -o /tmp/pag_ent.html $URL/entrar_sala.php
  checa "sala de 13 h sem nenhuma atividade e fechada" finalizada "$(st_sala ZA01)"
  checa "sala de 13 h com jogador ativo agora continua aberta" aberta "$(st_sala ZB01)"
  checa "sala recente (1 h) continua aberta" aberta "$(st_sala ZC01)"
  checa "sala ja finalizada continua finalizada" finalizada "$(st_sala ZD01)"
  checa "sala abandonada com bingo pendente (13 h) e fechada" finalizada "$(st_sala ZE01)"
  checa "sala fechada nao aparece na lista de salas disponiveis" 0 "$(grep -c 'SALA: ZA01' /tmp/pag_ent.html)"
  mkroom ZF01 aberta 13 -
  curl -s -o /dev/null $URL/criar_sala.php
  checa "a lista do criar_sala tambem fecha salas inativas" finalizada "$(st_sala ZF01)"
  for cod in ZA01 ZB01 ZC01 ZD01 ZE01 ZF01; do rmroom "$cod"; done
  rm -f /tmp/pag_ent.html
}

temf()       { echo "$1" | grep -cF -- "$2"; }
jog_status() { curl -s -b "$PJ" -c "$PJ" $URL/ajax_status.php; }

# Confere a sintaxe do JavaScript inline de uma pagina (precisa do node; sem ele, avisa e pula).
js_sintaxe() {  # uso: js_sintaxe NOME JAR URL
  command -v node >/dev/null 2>&1 || { echo "AVISO   node ausente: pulei a checagem de sintaxe do JS de $1 (sudo apt install nodejs)"; return; }
  curl -s -b "$2" "$3" | python3 -c 'import sys,re; h=sys.stdin.read(); s=re.findall(r"<script[^>]*>(.*?)</script>", h, re.S); print("\n".join(s))' > /tmp/js_check.js
  if node --check /tmp/js_check.js >/dev/null 2>&1; then checa "sintaxe do JavaScript de $1" ok ok; else checa "sintaxe do JavaScript de $1" ok erro; fi
  rm -f /tmp/js_check.js
}

cenario_vitoria() {
  echo; echo "##### AVISO DE VITORIA PARA O JOGADOR #####"
  preparar_sala
  local R S P1
  host_get "ajax_adicionar_premio.php?nome=P1" >/dev/null
  P1=$(q "SELECT id FROM premios WHERE partida_id=$PID AND nome_premio='P1'")
  js_sintaxe "sala_jogador" "$PJ" "$URL/sala_jogador.php"
  js_sintaxe "sala_host" "$HJ" "$URL/sala_host.php?id=$PID"
  R=$(sortear)
  checa "um unico vencedor: a cartela cheia ganha" true "$(bingo_de "$R")"
  checa "status da partida com um unico vencedor e 'bingo' (nao 'finalizada')" bingo "$(status_p)"
  S=$(jog_status)
  checa "o jogador ve o status 'bingo'" 1 "$(temf "$S" '"status":"bingo"')"
  checa "o jogador ve o vencedor (JOGADOR1)" 1 "$(temf "$S" '"vencedores":["JOGADOR1"]')"
  checa "o texto de status mostra o BINGO e o nome" 1 "$(temf "$S" 'BINGO: JOGADOR1')"
  checa "o jogador ve qual premio esta em jogo" 1 "$(temf "$S" '"premio_atual":"P1"')"
  checa "host resolve a premiacao (dividir)" 302 "$(host_get "resolver_vitoria.php?acao=dividir")"
  S=$(jog_status)
  checa "depois de resolver, o jogador ve a partida aberta" 1 "$(temf "$S" '"status":"aberta"')"
  checa "o jogador ve o ultimo premio e o ganhador" 1 "$(temf "$S" '"ultimo_premio":{"nome":"P1","ganhadores":"JOGADOR1"}')"
  checa "data da entrega gravada no premio" 1 "$(q "SELECT COUNT(*) FROM premios WHERE id=$P1 AND data_ganho IS NOT NULL")"
  host_get "finalizar_sala.php" >/dev/null
  S=$(jog_status)
  checa "sala fechada pelo host: o jogador ve 'finalizada'" 1 "$(temf "$S" '"status":"finalizada"')"
  checa "e o texto de fim de jogo" 1 "$(temf "$S" 'Fim de jogo')"
}

J1=/tmp/emp_j1.txt; J2=/tmp/emp_j2.txt; J3=/tmp/emp_j3.txt
C2='{"B":[1,2,3,4,5],"I":[16,17,18,19,20],"N":[31,32,33,34],"G":[46,47,48,49,50],"O":[69,70,71,72,75]}'
jtxt() { curl -s -b "$1" -c "$1" "$URL/$2"; }
entrar_emp() { curl -s -o /dev/null -w "%{http_code}" -c "$2" -X POST --data-urlencode "nick=$1" -d "codigo_sala=ZT01" --data-urlencode "pin=1234" --data-urlencode "numeros_final=$3" $URL/entrar_sala.php; }

# Sala ZT01: host + JOGADOR1 e JOGADOR2 (cartela vencedora igual) + JOGADOR3 (cartela que nao ganha);
# so as bolas 69-72 ficam por sortear; o premio P1 ja nasce ativo.
preparar_empate() {
  limpar; rm -f "$HJ" "$J1" "$J2" "$J3"
  checa "host cria a sala ZT01" 302 "$(curl -s -o /dev/null -w "%{http_code}" -c "$HJ" -X POST --data-urlencode "nome=TESTEHOST" -d "codigo_manual=ZT01" $URL/criar_sala.php)"
  PID=$(q "SELECT id FROM partidas WHERE codigo_sala='ZT01'")
  checa "JOGADOR1 entra" 302 "$(entrar_emp JOGADOR1 "$J1" "$C1")"
  checa "JOGADOR2 entra (mesma cartela)" 302 "$(entrar_emp JOGADOR2 "$J2" "$C1")"
  checa "JOGADOR3 entra (outra cartela)" 302 "$(entrar_emp JOGADOR3 "$J3" "$C2")"
  local VALORES="" ORD=0 n
  for n in $(seq 1 75); do case $n in 69|70|71|72) continue;; esac; ORD=$((ORD+1)); VALORES="$VALORES${VALORES:+,}($PID,$n,$ORD)"; done
  q "INSERT INTO numeros_sorteados (partida_id, numero, ordem) VALUES $VALORES"
  host_get "ajax_adicionar_premio.php?nome=P1" >/dev/null
  P1=$(q "SELECT id FROM premios WHERE partida_id=$PID AND nome_premio='P1'")
}

cenario_empate() {
  echo; echo "##### EMPATE: VOTACAO E PEDRAS #####"
  preparar_empate
  local R RV ID2 arq n404=0
  RV=$(jtxt "$J1" "ajax_votar.php?tipo=dividir")
  checa "voto antes do bingo e recusado ('bingo para decidir')" 1 "$(temf "$RV" 'bingo para decidir')"
  R=$(sortear)
  checa "os dois que completaram a cartela ganham juntos" true "$(bingo_de "$R")"
  checa "status 'bingo' com dois vencedores" bingo "$(status_p)"
  RV=$(jtxt "$J3" "ajax_votar.php?tipo=sorteio")
  checa "voto de quem NAO ganhou e recusado ('quem fez bingo')" 1 "$(temf "$RV" 'quem fez bingo')"
  RV=$(jtxt "$J1" "ajax_votar.php?tipo=abc")
  checa "tipo de voto invalido e recusado ('Voto inv')" 1 "$(temf "$RV" 'Voto inv')"
  checa "nenhum voto foi gravado ate aqui" 0 "$(q "SELECT COUNT(*) FROM votos WHERE partida_id=$PID")"
  RV=$(jtxt "$J1" "ajax_votar.php?tipo=dividir")
  checa "voto de vencedor e aceito" 1 "$(temf "$RV" '"ok":true')"
  RV=$(jtxt "$J1" "ajax_votar.php?tipo=sorteio")
  checa "voto repetido e recusado ('votou')" 1 "$(temf "$RV" 'votou')"
  ID2=$(q "SELECT id FROM jogadores WHERE partida_id=$PID AND nome='JOGADOR2'")
  q "INSERT INTO votos (partida_id, jogador_id, voto) VALUES ($PID, $ID2, 'dividir')"
  q "INSERT INTO votos (partida_id, jogador_id, voto) VALUES ($PID, $ID2, 'pedra_maior')" 2>/dev/null
  checa "o banco recusa um segundo voto do mesmo jogador (UNIQUE)" 1 "$(q "SELECT COUNT(*) FROM votos WHERE partida_id=$PID AND jogador_id=$ID2")"
  checa "host resolve sem escolher manualmente" 302 "$(host_get "resolver_vitoria.php")"
  checa "decidem so os votos dos vencedores (dividir): premio entregue" entregue "$(status_pr "$P1")"
  checa "os dois vencedores receberam o premio" "JOGADOR1, JOGADOR2" "$(q "SELECT ganhadores_nomes FROM premios WHERE id=$P1")"

  preparar_empate
  R=$(sortear)
  checa "novo empate: os dois ganham juntos" true "$(bingo_de "$R")"
  jtxt "$J1" "ajax_votar.php?tipo=sorteio" >/dev/null
  jtxt "$J2" "ajax_votar.php?tipo=sorteio" >/dev/null
  host_get "resolver_vitoria.php" >/dev/null
  checa "pedra maior: o desempate comeca" desempate "$(status_p)"
  checa "as pedras dos vencedores sao diferentes" 2 "$(q "SELECT COUNT(DISTINCT numero_pedra) FROM desempate WHERE partida_id=$PID")"
  host_get "resolver_vitoria.php" >/dev/null
  checa "apos a 2a resolucao a partida volta a aberta" aberta "$(status_p)"
  checa "o premio foi para um so vencedor" 1 "$(q "SELECT COUNT(*) FROM premios WHERE id=$P1 AND ganhadores_nomes NOT LIKE '%,%'")"
  host_get "ajax_adicionar_premio.php?nome=P2" >/dev/null
  R=$(sortear)
  checa "quem perdeu a pedra ganha o proximo premio na bola seguinte" true "$(bingo_de "$R")"

  checa "gerar_pedras_distintas: 2000 sorteios de 5 pedras, todas distintas e entre 1 e 75" ok "$(cd "$HOME/bingo" && php -r 'require "lib/pedras.php"; $ok = true; for ($i = 0; $i < 2000; $i++) { $p = gerar_pedras_distintas(5); if (count(array_unique($p)) !== 5 || min($p) < 1 || max($p) > 75) { $ok = false; } } echo $ok ? "ok" : "erro";')"
  for arq in ajax_gerar_desempate ajax_pedra_maior ajax_resultado_desempate ajax_verificar_votos; do
    [ "$(curl -s -o /dev/null -w "%{http_code}" $URL/$arq.php)" = "404" ] && n404=$((n404+1))
  done
  checa "os 4 endpoints antigos do empate nao existem mais (404)" 4 "$n404"
  rm -f "$J1" "$J2" "$J3"
}

cenario_honra
cenario_xss
cenario_exclusao
cenario_inatividade
cenario_vitoria
cenario_empate
echo
[ "$FALHAS" = "0" ] && echo "TODOS OS $TOTAL CASOS OK" || echo "$FALHAS DE $TOTAL CASO(S) COM FALHA"
