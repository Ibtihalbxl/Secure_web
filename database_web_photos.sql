USE autoboutique_db;

-- Photos Pexels pour les produits sans image.
-- Les photos locales fournies pour sièges, tapis, supports téléphone et entretien
-- gardent la priorité dans includes/functions.php.
UPDATE products AS p
JOIN categories AS c ON c.id = p.category_id
SET p.image = CASE c.name
  WHEN 'Accessoires moteur' THEN 'https://images.pexels.com/photos/8237050/pexels-photo-8237050.jpeg?auto=compress&cs=tinysrgb&w=960'
  WHEN 'Audio' THEN 'https://images.pexels.com/photos/13811121/pexels-photo-13811121.jpeg?auto=compress&cs=tinysrgb&w=960'
  WHEN 'Confort' THEN 'https://images.pexels.com/photos/441179/pexels-photo-441179.jpeg?auto=compress&cs=tinysrgb&w=960'
  WHEN 'Éclairage' THEN 'https://images.pexels.com/photos/30792110/pexels-photo-30792110.jpeg?auto=compress&cs=tinysrgb&w=960'
  WHEN 'Électronique' THEN 'https://images.pexels.com/photos/12396468/pexels-photo-12396468.jpeg?auto=compress&cs=tinysrgb&w=960'
  WHEN 'Entretien' THEN 'https://images.pexels.com/photos/35871082/pexels-photo-35871082.jpeg?auto=compress&cs=tinysrgb&w=960'
  WHEN 'Extérieur' THEN 'https://images.pexels.com/photos/9120440/pexels-photo-9120440.jpeg?auto=compress&cs=tinysrgb&w=960'
  WHEN 'Intérieur' THEN 'https://images.pexels.com/photos/28957935/pexels-photo-28957935.jpeg?auto=compress&cs=tinysrgb&w=960'
  WHEN 'Multimédia' THEN 'https://images.pexels.com/photos/3738982/pexels-photo-3738982.jpeg?auto=compress&cs=tinysrgb&w=960'
  WHEN 'Outils automobiles' THEN 'https://images.pexels.com/photos/10126655/pexels-photo-10126655.jpeg?auto=compress&cs=tinysrgb&w=960'
  WHEN 'Personnalisation' THEN 'https://images.pexels.com/photos/9120440/pexels-photo-9120440.jpeg?auto=compress&cs=tinysrgb&w=960'
  WHEN 'Pneumatiques' THEN 'https://images.pexels.com/photos/6905641/pexels-photo-6905641.jpeg?auto=compress&cs=tinysrgb&w=960'
  WHEN 'Protection' THEN 'https://images.pexels.com/photos/441179/pexels-photo-441179.jpeg?auto=compress&cs=tinysrgb&w=960'
  WHEN 'Rangement' THEN 'https://images.pexels.com/photos/30563011/pexels-photo-30563011.jpeg?auto=compress&cs=tinysrgb&w=960'
  WHEN 'Sécurité' THEN 'https://images.pexels.com/photos/5403208/pexels-photo-5403208.jpeg?auto=compress&cs=tinysrgb&w=960'
  ELSE p.image
END
WHERE (p.image IS NULL OR p.image = '')
  AND c.name IN (
    'Accessoires moteur','Audio','Confort','Éclairage','Électronique','Entretien',
    'Extérieur','Intérieur','Multimédia','Outils automobiles','Personnalisation',
    'Pneumatiques','Protection','Rangement','Sécurité'
  );
