#!/usr/bin/env bash

BASE_DIR="app/Http/Resources"
mkdir -p "$BASE_DIR"

FILES=(
  "DepartementResource.php"
  "DistrictResource.php"
  "CommuneResource.php"
  "ArrondissementResource.php"
  "ProduitAdministreResource.php"
  "FicheNotificationResource.php"
)

for FILE in "${FILES[@]}"; do
  CLASS_NAME="${FILE%.php}"
  FULL_PATH="$BASE_DIR/$FILE"

  if [ -f "$FULL_PATH" ]; then
    echo "Déjà existant : $FULL_PATH"
  else
    cat > "$FULL_PATH" <<EOF
<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class $CLASS_NAME extends JsonResource
{
    /**
     * Transform the resource into an array.
     */
    public function toArray(\$request): array
    {
        return parent::toArray(\$request);
        // TODO: adapter les champs retournés pour $CLASS_NAME
    }
}
EOF
    echo "Créé : $FULL_PATH"
  fi
done
