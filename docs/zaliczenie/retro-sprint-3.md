# Retrospektywa Sprintu 3 (17.11 - 30.11.2026)

## Liczby

Plan miał 51 SP: frontend 24 SP, backend 27 SP, z czego 43 SP to były zaległości ze Sprintu 2. W milestone Sprint 3 nie zamknęliśmy żadnego issue, więc wynik to 0 SP (3 SP, jeśli PR z headerem wejdzie przed zamknięciem milestone).

Jedyna nowa praca w sprincie to header, bottom nav i sidebar zgodne z Figmą (#41, PR #54). PR jest gotowy od 23.11, testy w CI przechodzą, konfliktów nie ma. Brakuje tylko jednego approve, którego wymaga reguła na main.

Trzy PR-y frontendu (ESLint, Badge, Avatar) i PR z Sanctum w backendzie nie dostały żadnego nowego commita od początku listopada. Listę rozgrywek i BracketMatch założyliśmy jako issue, ale nikt ich nie zaczął. Backend znowu nie zamknął nic, to już trzeci sprint z rzędu. PR z dokumentami ADR w backendzie został zamknięty bez merge.

Sprint formalnie skończył się 30.11, ale zamykamy go dopiero 9.12, bo nikt nie zrobił planowania kolejnego.

Do Sprintu 4 i 5 przechodzi 19 issue (51 SP) i 6 otwartych PR-ów. Jeśli header wejdzie wcześniej, będzie to 18 issue i 48 SP.

## Co poszło dobrze

- Header, bottom nav i sidebar są zrobione razem z testami i stories, a w Figmie są te same komponenty.
- Michał zrobił review PR-a z Sanctum i dał approve.
- Mamy milestone'y i etykiety przy wszystkich issue i PR-ach, więc stan sprintu widać od razu.

## Co nie poszło

- Żadne zadanie nie trafiło na main przez całe dwa tygodnie.
- Postanowienia z retro Sprintu 2 (poprawki po review w 2 dni, najpierw kończymy otwarte PR-y) nie zadziałały. Uwagi z 3.11 dalej wiszą.
- PR, który jest gotowy, czeka na approve ponad dwa tygodnie.
- Nie było przeglądu tablicy w połowie sprintu ani przypominania na Discordzie.
- Sprint skończył się bez retro i bez planowania, więc przez ponad tydzień nie było jasne, nad czym pracujemy.

## Dlaczego

- Koniec listopada to kolokwia i projekty z innych przedmiotów, więc na ten projekt zostało bardzo mało czasu.
- Plan dalej był ułożony pod to, co chcieliśmy zrobić, a nie pod to, ile realnie robimy. 51 SP przy 10 SP w poprzednim sprincie.
- Approve na main może dać tylko jedna osoba z zespołu, więc jak jej nie ma, nic nie wchodzi.
- Backend dalej stoi na Sanctum i schemacie bazy, a od nich zależą wszystkie endpointy.

## Co zmieniamy w Sprincie 4

1. Planujemy mniej: około 25 SP na cały zespół, z czego prawie jedna trzecia to PR-y, które są już prawie gotowe. Reszta zaległości idzie od razu do Sprintu 5.
2. Każdy, kto ma otwarty PR z uwagami, poprawia go w pierwszym tygodniu albo pisze, że nie da rady, i wtedy zadanie przejmuje ktoś inny.
3. Approve na PR może dać każdy z zespołu, nie tylko jedna osoba. Review robimy w ciągu 2 dni od otwarcia PR-a.
4. W połowie sprintu (16.12) krótki przegląd tablicy na Discordzie.
5. Retro i planowanie robimy w dniu końca sprintu, a nie tydzień później.
