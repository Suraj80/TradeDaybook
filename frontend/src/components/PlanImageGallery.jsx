function PlanImageGallery({ images, imageLabel = 'Plan chart' }) {
  return <div className="premarket-image-gallery">{images.map((image, index) => <figure key={image.id}><a href={image.url} target="_blank" rel="noreferrer" aria-label={'Open ' + imageLabel.toLowerCase() + ' ' + (index + 1) + ' at full size'}><img src={image.url} alt={image.name || imageLabel + ' ' + (index + 1)} loading="lazy" /></a><figcaption>{image.name || imageLabel + ' ' + (index + 1)}</figcaption></figure>)}</div>
}

export default PlanImageGallery
