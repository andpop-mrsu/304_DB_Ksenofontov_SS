#!/bin/bash

chcp 65001 2>/dev/null
export LANG=ru_RU.UTF-8
export LC_ALL=ru_RU.UTF-8

sqlite3 movies_rating.db < db_init.sql

echo "Найти все пары пользователей, оценивших один и тот же фильм. Устранить дубликаты, проверить отсутствие пар с самим собой. Для каждой пары должны быть указаны имена пользователей и название фильма, который они оценили. В списке оставить первые 100 записей."
echo --------------------------------------------------
sqlite3 movies_rating.db -box -echo "SELECT u1.name AS user1, u2.name AS user2, m.title FROM ratings r1 JOIN ratings r2 ON r1.movie_id = r2.movie_id AND r1.user_id < r2.user_id JOIN users u1 ON u1.id = r1.user_id JOIN users u2 ON u2.id = r2.user_id JOIN movies m ON m.id = r1.movie_id LIMIT 100;"
echo " "

echo "Найти 10 самых старых оценок от разных пользователей, вывести названия фильмов, имена пользователей, оценку, дату отзыва в формате ГГГГ-ММ-ДД."
echo --------------------------------------------------
sqlite3 movies_rating.db -box -echo "SELECT m.title, u.name AS user_name, r.rating, strftime('%Y-%m-%d', r.timestamp, 'unixepoch') AS rated_date FROM ratings r JOIN (SELECT user_id, MIN(timestamp) AS min_ts FROM ratings GROUP BY user_id) first_r ON first_r.user_id = r.user_id AND first_r.min_ts = r.timestamp JOIN users u ON u.id = r.user_id JOIN movies m ON m.id = r.movie_id ORDER BY r.timestamp ASC LIMIT 10;"
echo " "

echo "Вывести в одном списке все фильмы с максимальным средним рейтингом и все фильмы с минимальным средним рейтингом. Общий список отсортировать по году выпуска и названию фильма. В зависимости от рейтинга в колонке \"Рекомендуем\" для фильмов должно быть написано \"Да\" или \"Нет\"."
echo --------------------------------------------------
sqlite3 movies_rating.db -box -echo "WITH avg_ratings AS (SELECT movie_id, AVG(rating) AS avg_r FROM ratings GROUP BY movie_id), bounds AS (SELECT MAX(avg_r) AS mx, MIN(avg_r) AS mn FROM avg_ratings) SELECT m.title, m.year, ar.avg_r AS avg_rating, CASE WHEN ar.avg_r = b.mx THEN 'Да' ELSE 'Нет' END AS \"Рекомендуем\" FROM avg_ratings ar JOIN movies m ON m.id = ar.movie_id CROSS JOIN bounds b WHERE ar.avg_r = b.mx OR ar.avg_r = b.mn ORDER BY m.year, m.title;"
echo " "

echo "Вычислить количество оценок и среднюю оценку, которую дали фильмам пользователи-мужчины в период с 2011 по 2014 год."
echo --------------------------------------------------
sqlite3 movies_rating.db -box -echo "SELECT COUNT(*) AS ratings_count, AVG(r.rating) AS avg_rating FROM ratings r JOIN users u ON u.id = r.user_id WHERE u.gender = 'male' AND r.timestamp >= strftime('%s','2011-01-01') AND r.timestamp < strftime('%s','2015-01-01');"
echo " "

echo "Составить список фильмов с указанием средней оценки и количества пользователей, которые их оценили. Полученный список отсортировать по году выпуска и названиям фильмов. В списке оставить первые 20 записей."
echo --------------------------------------------------
sqlite3 movies_rating.db -box -echo "SELECT m.title, m.year, AVG(r.rating) AS avg_rating, COUNT(DISTINCT r.user_id) AS users_count FROM movies m JOIN ratings r ON r.movie_id = m.id GROUP BY m.id, m.title, m.year ORDER BY m.year, m.title LIMIT 20;"
echo " "

echo "Определить самый распространенный жанр фильма и количество фильмов в этом жанре. Отдельную таблицу для жанров не использовать, жанры нужно извлекать из таблицы movies."
echo --------------------------------------------------
sqlite3 movies_rating.db -box -echo "WITH RECURSIVE split(movie_id, genre, rest) AS (SELECT id, '', genres || '|' FROM movies UNION ALL SELECT movie_id, substr(rest, 1, instr(rest, '|') - 1), substr(rest, instr(rest, '|') + 1) FROM split WHERE rest <> '') SELECT genre, COUNT(*) AS movies_count FROM split WHERE genre <> '' GROUP BY genre ORDER BY movies_count DESC LIMIT 1;"
echo " "

echo "Вывести список из 10 последних зарегистрированных пользователей в формате \"Фамилия Имя|Дата регистрации\" (сначала фамилия, потом имя)."
echo --------------------------------------------------
sqlite3 movies_rating.db -box -echo "SELECT CASE WHEN instr(name, ' ') > 0 THEN substr(name, instr(name, ' ') + 1) || ' ' || substr(name, 1, instr(name, ' ') - 1) ELSE name END || '|' || register_date AS user_info FROM users ORDER BY register_date DESC LIMIT 10;"
echo " "

echo "С помощью рекурсивного CTE определить, на какие дни недели приходился ваш день рождения в каждом году."
echo --------------------------------------------------
sqlite3 movies_rating.db -box -echo "WITH RECURSIVE years(y) AS (SELECT 2000 UNION ALL SELECT y + 1 FROM years WHERE y < 2030) SELECT y AS year, printf('%04d-12-22', y) AS birthday, CASE strftime('%w', printf('%04d-12-22', y)) WHEN '0' THEN 'Воскресенье' WHEN '1' THEN 'Понедельник' WHEN '2' THEN 'Вторник' WHEN '3' THEN 'Среда' WHEN '4' THEN 'Четверг' WHEN '5' THEN 'Пятница' WHEN '6' THEN 'Суббота' END AS weekday FROM years;"
echo " "