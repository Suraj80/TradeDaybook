function PlanImageGallery({ images }) {
  return <div className="premarket-image-gallery">{images.map((image, index) => <figure key={image.id}><a href={image.url} target="_blank" rel="noreferrer" aria-label={'Open plan chart ' + (index + 1) + ' at full size'}><img src={image.url} alt={image.name || 'Plan chart ' + (index + 1)} loading="lazy" /></a><figcaption>{image.name || 'Chart ' + (index + 1)}</figcaption></figure>)}</div>
}

export default PlanImageGallery
